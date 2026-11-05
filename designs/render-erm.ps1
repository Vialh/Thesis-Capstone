Add-Type -AssemblyName System.Drawing
$out = Join-Path $PSScriptRoot 'entity-relationship-model.png'
$bmp = New-Object System.Drawing.Bitmap 3000,2350
$g = [System.Drawing.Graphics]::FromImage($bmp)
$g.Clear([System.Drawing.Color]::FromArgb(248,250,252))
$g.SmoothingMode = 'AntiAlias'
$g.TextRenderingHint = 'AntiAliasGridFit'
$title = New-Object System.Drawing.Font 'Arial',32,([System.Drawing.FontStyle]::Bold)
$head = New-Object System.Drawing.Font 'Arial',17,([System.Drawing.FontStyle]::Bold)
$font = New-Object System.Drawing.Font 'Consolas',15
$small = New-Object System.Drawing.Font 'Arial',15
$ink = [System.Drawing.Brushes]::DarkSlateGray
$g.DrawString('PRINTING SHOP | ENTITY RELATIONSHIP MODEL',$title,$ink,70,35)
$g.DrawString('Core business entities  |  Selected attributes  |  PK = primary key   FK = foreign key',$small,$ink,73,96)
$nodes = @{}
function Entity($name,$x,$y,$fields) {
    $nodes[$name] = @{ x=$x; y=$y; w=590; h=100+34*$fields.Count; fields=$fields }
}
Entity 'CATEGORIES' 80 190 @('id PK','name','description')
Entity 'PRODUCTS' 820 190 @('id PK','category_id FK (nullable)','name','price','stock','low_stock_threshold')
Entity 'SALES' 1560 190 @('id PK','product_id FK','user_id FK (nullable)','login_log_id FK (nullable)','transaction_reference','quantity','total_price','material_cost','sold_at')
Entity 'USERS' 2300 190 @('id PK','name','username','email','password','role','status')
Entity 'STOCK_MOVEMENTS' 80 820 @('id PK','product_id FK','type','quantity','remarks')
Entity 'PRODUCT_RAW_MATERIAL' 820 820 @('id PK','product_id FK','raw_material_id FK','quantity_per_unit','print_width_ft','print_height_ft','allowance_cm')
Entity 'RAW_MATERIALS' 1560 820 @('id PK','name','category','unit','quantity','minimum_stock','unit_cost','roll_width_ft')
Entity 'LOGIN_LOGS' 2300 820 @('id PK','user_id FK (nullable)','signed_in_at','signed_out_at')
Entity 'PRINTING_JOBS' 80 1510 @('id PK','job_code','customer_name','job_description','job_date')
Entity 'RAW_MATERIAL_USAGES' 820 1510 @('id PK','printing_job_id FK','raw_material_id FK','quantity','unit_cost')
Entity 'RAW_MATERIAL_MOVEMENTS' 1560 1510 @('id PK','raw_material_id FK','printing_job_id FK (nullable)','restock_batch_id FK (nullable)','recorded_by_id FK (nullable)','type','quantity','quantity_before','quantity_after','purchase_total')
Entity 'RESTOCK_BATCHES' 2300 1510 @('id PK','recorded_by_id FK (nullable)','supplier','reference','total_cost')
$pen = New-Object System.Drawing.Pen ([System.Drawing.Color]::FromArgb(76,101,128)),3
function Link($a,$b,$sideA,$sideB,$ca,$cb,$offset=0) {
    $n=$nodes[$a]; $m=$nodes[$b]
    function Anchor($v,$s) {
      switch($s) { 'L' {return [System.Drawing.PointF]::new($v.x,$v.y+$v.h/2)} 'R' {return [System.Drawing.PointF]::new($v.x+$v.w,$v.y+$v.h/2)} 'T' {return [System.Drawing.PointF]::new($v.x+$v.w/2,$v.y)} 'B' {return [System.Drawing.PointF]::new($v.x+$v.w/2,$v.y+$v.h)} }
    }
    $p=Anchor $n $sideA; $q=Anchor $m $sideB
    if ($sideA -in @('L','R') -and $sideB -in @('L','R')) {
      $mid=($p.X+$q.X)/2+$offset
      $pts=[System.Drawing.PointF[]]@($p,[System.Drawing.PointF]::new($mid,$p.Y),[System.Drawing.PointF]::new($mid,$q.Y),$q)
    } else {
      $mid=($p.Y+$q.Y)/2+$offset
      $pts=[System.Drawing.PointF[]]@($p,[System.Drawing.PointF]::new($p.X,$mid),[System.Drawing.PointF]::new($q.X,$mid),$q)
    }
    $g.DrawLines($pen,$pts)
    foreach($entry in @(@($p,$sideA,$ca),@($q,$sideB,$cb))) {
      $pt=$entry[0]; $s=$entry[1]; $label=$entry[2]; $dx=8; $dy=8
      switch($s) { 'L' {$dx=-59;$dy=-28} 'R' {$dx=8;$dy=-28} 'T' {$dx=8;$dy=-29} 'B' {$dx=8;$dy=6} }
      $size=$g.MeasureString($label,$small)
      $g.FillRectangle([System.Drawing.Brushes]::White,$pt.X+$dx,$pt.Y+$dy,$size.Width,$size.Height)
      $g.DrawString($label,$small,$ink,$pt.X+$dx,$pt.Y+$dy)
    }
}
Link 'CATEGORIES' 'PRODUCTS' R L '0..1' '0..*'
Link 'PRODUCTS' 'SALES' R L '1' '0..*'
Link 'USERS' 'SALES' L R '0..1' '0..*'
Link 'PRODUCTS' 'STOCK_MOVEMENTS' B T '1' '0..*' -45
Link 'PRODUCTS' 'PRODUCT_RAW_MATERIAL' B T '1' '0..*' 45
Link 'RAW_MATERIALS' 'PRODUCT_RAW_MATERIAL' L R '1' '0..*'
Link 'USERS' 'LOGIN_LOGS' B T '0..1' '0..*'
Link 'LOGIN_LOGS' 'SALES' L B '0..1' '0..*' -65
Link 'PRINTING_JOBS' 'RAW_MATERIAL_USAGES' R L '1' '0..*'
Link 'RAW_MATERIALS' 'RAW_MATERIAL_USAGES' B T '1' '0..*' -70
Link 'RAW_MATERIALS' 'RAW_MATERIAL_MOVEMENTS' B T '1' '0..*' 50
Link 'RESTOCK_BATCHES' 'RAW_MATERIAL_MOVEMENTS' L R '0..1' '0..*'
foreach($name in $nodes.Keys) {
  $n=$nodes[$name]
  $g.FillRectangle([System.Drawing.Brushes]::White,$n.x,$n.y,$n.w,$n.h)
  $brush=New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(30,58,95))
  $g.FillRectangle($brush,$n.x,$n.y,$n.w,58)
  $g.DrawRectangle($pen,$n.x,$n.y,$n.w,$n.h)
  $g.DrawString($name,$head,[System.Drawing.Brushes]::White,$n.x+18,$n.y+16)
  $i=0
  foreach($field in $n.fields) { $g.DrawString($field,$font,$ink,$n.x+20,$n.y+76+34*$i); $i++ }
  $brush.Dispose()
}
$g.DrawString('Additional links: USERS (0..1) to RESTOCK_BATCHES (0..*), USERS (0..1) to RAW_MATERIAL_MOVEMENTS (0..*),',$small,$ink,80,2045)
$g.DrawString('PRINTING_JOBS (0..1) to RAW_MATERIAL_MOVEMENTS (0..*). These links are listed here to keep the diagram readable.',$small,$ink,80,2080)
$g.DrawString('Supporting entities: product_activities, product_activity_reads, admin_audit_logs, password_recovery_requests, notifications, shop_settings.',$small,$ink,80,2145)
$g.DrawString('Roles (super_admin, admin, employee) are stored in USERS. Customer and supplier names are text fields.',$small,$ink,80,2180)
$g.DrawString('Cardinality: 1 = exactly one   |   0..1 = optional one   |   0..* = zero or many. Framework infrastructure tables omitted.',$small,$ink,80,2250)
$bmp.Save($out,[System.Drawing.Imaging.ImageFormat]::Png)
$g.Dispose(); $bmp.Dispose()
Write-Output $out
