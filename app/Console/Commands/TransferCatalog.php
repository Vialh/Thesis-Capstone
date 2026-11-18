<?php
namespace App\Console\Commands;
use App\Models\Product;

use Illuminate\Console\Command;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class TransferCatalog extends Command
{
    protected $signature = 'catalog:transfer {action : export or import} {file? : Private JSON file path} {--apply : Apply an import after reviewing its counts}';
    protected $description = 'Transfer only catalog data and product images, never accounts or transaction history';
    private const FIELDS = [
        'categories'=>['name'],
        'raw_materials'=>['name','category','unit','quantity','minimum_stock','unit_cost','description','archived_at','roll_width_ft'],
        'products'=>['name','description','price','stock','low_stock_threshold','category_id','image','archived_at','product_type'],
        'product_raw_material'=>['product_id','raw_material_id','quantity_per_unit','print_width_ft','print_height_ft','allowance_cm'],
    ];

    public function handle(): int
    {
        try {
            $file = $this->argument('file') ?: storage_path('app/private/catalog-transfer.json');
            if ($this->argument('action') === 'export') {
                if (is_file($file)) throw new \RuntimeException('The export file already exists. Choose a new filename to preserve it.');
                $data = DB::transaction(function () {
                    $tables=[];
                    foreach (self::FIELDS as $table=>$fields) {
                        $tables[$table]=DB::table($table)->orderBy('id')->get()->map(fn($row)=>Arr::only((array)$row,array_merge(['id'],$fields)))->all();
                    }
                    $images=[]; $missing=0;
                    foreach (collect($tables['products'])->pluck('image')->filter()->unique() as $path) {
                        $stored = DB::table('product_images')->where('path', $path)->value('contents');
                        if ($stored !== null) { $images[$path] = $stored; continue; }
                        if (!str_starts_with($path,'products/') || str_contains($path,'..') || !Storage::disk('public')->exists($path)) { $missing++; continue; }
                        $images[$path]=base64_encode(Storage::disk('public')->get($path));
                    }
                    return ['format'=>'cmt-catalog-v1','tables'=>$tables,'images'=>$images,'missing_images'=>$missing];
                });
                if (!is_dir(dirname($file))) mkdir(dirname($file),0700,true);
                if (file_put_contents($file,json_encode($data,JSON_THROW_ON_ERROR))===false) throw new \RuntimeException('Could not write export file.');
                @chmod($file,0600);
                $this->summary($data);
                $this->info('Export saved: '.$file);
                if ($data['missing_images']) $this->warn($data['missing_images'].' product image files are missing locally and cannot be transferred.');
                return self::SUCCESS;
            }
            if ($this->argument('action') !== 'import') throw new \RuntimeException('Choose export or import.');
            if (!is_file($file) || filesize($file)>100*1024*1024) throw new \RuntimeException('Choose a catalog file smaller than 100 MB.');
            $data=json_decode(file_get_contents($file),true,512,JSON_THROW_ON_ERROR);
            $this->validateCatalog($data);
            $this->summary($data);
            if (!$this->option('apply')) {
                $this->info('Preview only. Add --apply to import into an empty product/material catalog. Existing accounts and histories are never changed.');
                return self::SUCCESS;
            }
            $written=[];
            try {
                Cache::lock('shop-data-write',120)->block(10,function () use ($data,&$written) {
                    DB::transaction(function () use ($data,&$written) {
                        if (DB::table('products')->exists() || DB::table('raw_materials')->exists()) throw new \RuntimeException('Import stopped: the destination already has products or materials. No records were changed.');
                        $maps=[]; $images=[];
                        foreach ($data['images'] as $old=>$encoded) {
                            $bytes=base64_decode($encoded,true);
                            $mime=getimagesizefromstring($bytes)['mime'];
                            $ext=['image/jpeg'=>'jpg','image/png'=>'png','image/gif'=>'gif','image/webp'=>'webp'][$mime];
                            $path='products/imported-'.Str::uuid().'.'.$ext;
                            \App\Services\ProductImageStore::save($path, $bytes);
                            $written[]=$path; $images[$old]=$path;
                        }
                        foreach (self::FIELDS as $table=>$fields) {
                            foreach ($data['tables'][$table] as $source) {
                                $row=Arr::only($source,$fields);
                                if ($table==='categories') {
                                    $existing=DB::table('categories')->where('name',$row['name'])->value('id');
                                    if ($existing) { $maps[$table][$source['id']]=$existing; continue; }
                                }
                                if ($table==='products') {
                                    $row['product_type'] ??= Product::inferLegacyType($row['name']);
                                    if (! array_key_exists($row['product_type'], Product::TYPES)) throw new \RuntimeException('Invalid product type.');
                                    $row['category_id']=empty($row['category_id']) ? null : $maps['categories'][$row['category_id']];
                                    $row['image']=$images[$row['image'] ?? ''] ?? null;
                                }
                                if ($table==='product_raw_material') {
                                    $row['product_id']=$maps['products'][$row['product_id']];
                                    $row['raw_material_id']=$maps['raw_materials'][$row['raw_material_id']];
                                }
                                $row['created_at']=now(); $row['updated_at']=now();
                                $maps[$table][$source['id']]=DB::table($table)->insertGetId($row);
                            }
                        }
                    });
                });
            } catch (\Throwable $error) {
                foreach ($written as $path) Storage::disk('public')->delete($path);
                throw $error;
            }
            $this->info('Catalog imported successfully. Accounts, sales, login history, and shop changes were not modified.');
            return self::SUCCESS;
        } catch (\Throwable $error) {
            $this->error($error->getMessage());
            return self::FAILURE;
        }
    }
    private function summary(array $data): void {
        foreach ($data['tables'] as $table=>$rows) $this->line($table.': '.count($rows));
        $this->line('image files: '.count($data['images']));
    }
    private function validateCatalog(array $data): void {
        if (($data['format']??null)!=='cmt-catalog-v1' || array_keys($data['tables']??[])!==array_keys(self::FIELDS) || !is_array($data['images']??null)) throw new \RuntimeException('Not a valid catalog-only transfer file.');
        $ids=[];
        foreach (self::FIELDS as $table=>$fields) {
            if (!is_array($data['tables'][$table])) throw new \RuntimeException('Invalid table data.');
            foreach ($data['tables'][$table] as $row) {
                if (!is_array($row) || !isset($row['id']) || !is_numeric($row['id']) || isset($ids[$table][$row['id']])) throw new \RuntimeException('Invalid or duplicate catalog identifier.');
                $ids[$table][$row['id']]=true;
                if ($table!=='product_raw_material' && (!is_string($row['name']??null) || trim($row['name'])==='')) throw new \RuntimeException('Catalog names are required.');
            }
        }
        foreach ($data['tables']['products'] as $row) {
            if (!empty($row['category_id']) && !isset($ids['categories'][$row['category_id']])) throw new \RuntimeException('Missing product category.');
        }
        foreach ($data['tables']['product_raw_material'] as $row) {
            if (!isset($ids['products'][$row['product_id']??''],$ids['raw_materials'][$row['raw_material_id']??'']) || !is_numeric($row['quantity_per_unit']??null) || $row['quantity_per_unit']<=0) throw new \RuntimeException('Invalid product/material link.');
        }
        foreach ($data['images'] as $path=>$encoded) {
            if (!is_string($encoded) || strlen($encoded)>8*1024*1024) throw new \RuntimeException('Invalid or oversized image.');
            $bytes=base64_decode($encoded,true);
            $info=$bytes===false ? false : @getimagesizefromstring($bytes);
            if (!$info || !in_array($info['mime'],['image/jpeg','image/png','image/gif','image/webp'],true)) throw new \RuntimeException('Catalog contains an invalid image file.');
        }
    }
}
