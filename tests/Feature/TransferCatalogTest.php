<?php
namespace Tests\Feature;
use App\Models\User;
use App\Models\Product;
use App\Models\RawMaterial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;
class TransferCatalogTest extends TestCase {
    use RefreshDatabase;
    private array $files=[];
    protected function tearDown(): void { foreach($this->files as $file) if(is_file($file)) unlink($file); parent::tearDown(); }
    private function file(): string { $path=storage_path('framework/testing/catalog-'.Str::uuid().'.json'); $this->files[]=$path; return $path; }
    private function exportCatalog(): string {
        Storage::fake('public');
        Storage::disk('public')->put('products/sample.gif',base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7'));
        $category=DB::table('categories')->insertGetId(['name'=>'Custom Prints','created_at'=>now(),'updated_at'=>now()]);
        $material=RawMaterial::create(['name'=>'Paper','unit'=>'sheet','quantity'=>42,'minimum_stock'=>3,'unit_cost'=>2]);
        $product=Product::create(['name'=>'Photo','price'=>25,'stock'=>0,'category_id'=>$category,'image'=>'products/sample.gif']);
        $product->rawMaterials()->attach($material->id,['quantity_per_unit'=>2]);
        $file=$this->file();
        $this->artisan('catalog:transfer',['action'=>'export','file'=>$file])->assertSuccessful();
        return $file;
    }
    public function test_export_contains_only_catalog_data_and_images(): void {
        User::factory()->create(['role'=>'super_admin']);
        $data=json_decode(file_get_contents($this->exportCatalog()),true);
        $this->assertSame(['categories','raw_materials','products','product_raw_material'],array_keys($data['tables']));
        $this->assertCount(1,$data['images']);
        $this->assertArrayNotHasKey('users',$data['tables']);
        $this->assertArrayNotHasKey('sales',$data['tables']);
    }
    public function test_import_remaps_ids_and_preserves_owner_and_categories(): void {
        $owner=User::factory()->create(['role'=>'super_admin']); $hash=$owner->password;
        $file=$this->exportCatalog();
        DB::table('product_raw_material')->delete(); DB::table('products')->delete(); DB::table('raw_materials')->delete();
        $categoryCount=DB::table('categories')->count();
        $this->artisan('catalog:transfer',['action'=>'import','file'=>$file])->assertSuccessful();
        $this->assertDatabaseCount('products',0);
        $this->artisan('catalog:transfer',['action'=>'import','file'=>$file,'--apply'=>true])->assertSuccessful();
        $product=Product::sole();
        $this->assertSame('Photo',$product->name);
        $this->assertSame(21,$product->availableQuantity());
        $this->assertDatabaseHas('product_images', ['path' => $product->image, 'mime_type' => 'image/gif']);
        $this->assertSame(json_decode(file_get_contents($file), true)['images']['products/sample.gif'], DB::table('product_images')->where('path', $product->image)->value('contents'));
        $this->assertDatabaseCount('categories',$categoryCount);
        $this->assertSame($hash,$owner->fresh()->password);
        $this->assertDatabaseCount('users',1);
        $this->assertDatabaseCount('sales',0);
        $this->assertDatabaseCount('admin_audit_logs',0);
    }
    public function test_existing_online_catalog_is_not_overwritten_or_duplicated(): void {
        $file=$this->exportCatalog();
        $this->artisan('catalog:transfer',['action'=>'import','file'=>$file,'--apply'=>true])->assertFailed();
        $this->assertDatabaseCount('products',1); $this->assertDatabaseCount('raw_materials',1);
    }
    public function test_bad_image_is_rejected_before_database_writes(): void {
        $file=$this->exportCatalog();
        $data=json_decode(file_get_contents($file),true); $data['images']['products/sample.gif']=base64_encode('<?php echo "bad";');
        file_put_contents($file,json_encode($data));
        DB::table('product_raw_material')->delete(); DB::table('products')->delete(); DB::table('raw_materials')->delete();
        $this->artisan('catalog:transfer',['action'=>'import','file'=>$file,'--apply'=>true])->assertFailed();
        $this->assertDatabaseCount('products',0);
    }
}
