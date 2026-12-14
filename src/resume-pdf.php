<?php
declare(strict_types=1);

function resume_pdf(string $name,array $sections,?string $photo=null,string $headline=''): string {
 $dir=__DIR__.'/resume-font/';
 $metrics=json_decode(file_get_contents($dir.'font.json'),true,16,JSON_THROW_ON_ERROR);
 $font=file_get_contents($dir.'DejaVuSans.ttf');
 if(!$font||!$metrics)throw new RuntimeException('PDF font assets missing');
 $stream=static fn(string $data,string $extra=''):string=>'<< /Length '.strlen($data).$extra." >>\nstream\n".$data."\nendstream";
 $map=str_repeat("\x00",131072);$widths=[];
 ksort($metrics,SORT_NUMERIC);
 foreach($metrics as $cp=>[$gid,$width]){
  $map[$cp*2]=chr(($gid>>8)&255);$map[$cp*2+1]=chr($gid&255);
  $widths[]=$cp.' ['.$width.']';
 }
 $encoding="/CIDInit /ProcSet findresource begin\n12 dict begin\nbegincmap\n/CIDSystemInfo << /Registry (Adobe) /Ordering (UCS) /Supplement 0 >> def\n/CMapName /SaikesUnicode def\n/CMapType 2 def\n1 begincodespacerange\n<0000> <FFFF>\nendcodespacerange\n1 beginbfrange\n<0000> <FFFF> <0000>\nendbfrange\nendcmap\nCMapName currentdict /CMap defineresource pop\nend\nend";
 $objects=[0,'<< /Type /Catalog /Pages 2 0 R >>','',
  '<< /Type /Font /Subtype /Type0 /BaseFont /DejaVuSans /Encoding /Identity-H /DescendantFonts [4 0 R] /ToUnicode 8 0 R >>',
  '<< /Type /Font /Subtype /CIDFontType2 /BaseFont /DejaVuSans /CIDSystemInfo << /Registry (Adobe) /Ordering (Identity) /Supplement 0 >> /FontDescriptor 5 0 R /CIDToGIDMap 7 0 R /W ['.implode(' ',$widths).'] /DW 600 >>',
  '<< /Type /FontDescriptor /FontName /DejaVuSans /Flags 32 /FontBBox [-1021 -463 1794 1233] /ItalicAngle 0 /Ascent 928 /Descent -236 /CapHeight 730 /StemV 80 /FontFile2 6 0 R >>',
  $stream(gzcompress($font),' /Filter /FlateDecode /Length1 '.strlen($font)),
  $stream(gzcompress($map),' /Filter /FlateDecode'),$stream($encoding)
 ];
 // The portrait has already been normalized to a 320×320 RGB JPEG on upload.
 if($photo!==null)$objects[]=$stream($photo,' /Type /XObject /Subtype /Image /Width 320 /Height 320 /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode');
 $units=static function(string $text)use($metrics):array{
  $chars=preg_split('//u',$text,-1,PREG_SPLIT_NO_EMPTY)?:[];$result=[];
  foreach($chars as $ch){
   $id=mb_ord($ch,'UTF-8');
   if($id===9||$id===160)$id=32;
   if(!isset($metrics[$id]))$id=0xFFFD;
   $result[]=[$id,$metrics[$id][1]];
  }
  return $result;
 };
 $wrap=static function(string $text,int $size,int $max=495)use($units):array{
  $rows=[];
  foreach(preg_split('/\R/u',$text)?:[] as $line){
   $chunk=[];$width=0;
   foreach(preg_split('/[\t\p{Z}]+/u',trim($line),-1,PREG_SPLIT_NO_EMPTY)?:[] as $word){
    $wordUnits=$units($word);
    $wordWidth=array_sum(array_column($wordUnits,1));
    $limit=($max*1000)/$size;
    if($chunk&&$width+318+$wordWidth>$limit){$rows[]=$chunk;$chunk=[];$width=0;}
    if($chunk){$chunk[]=[32,318];$width+=318;}
    foreach($wordUnits as [$id,$letterWidth]){
     if($chunk&&$width+$letterWidth>$limit){$rows[]=$chunk;$chunk=[];$width=0;}
     $chunk[]=[$id,$letterWidth];$width+=$letterWidth;
    }
   }
   $rows[]=$chunk;
  }
  return $rows;
 };
 $start=static fn():string=>"0.12 0.16 0.28 rg 48 785 499 2 re f\n";
 $nameRows=$wrap($name,27,$photo===null?492:365);
 $headlineRows=$headline!==''?$wrap($headline,13,$photo===null?492:365):[];
 $topHeight=max(149,67+count($nameRows)*32+count($headlineRows)*18);
 $bottom=794-$topHeight;
 $pages=[];$body="0.09 0.13 0.24 rg 43 ".$bottom." 509 ".$topHeight." re f\n0.49 0.80 0.73 rg 43 ".$bottom." 4 ".$topHeight." re f\n";$y=763;
 if($photo!==null)$body.="0.81 0.88 0.93 rg 441 673 94 94 re f\nq 88 0 0 88 444 676 cm /Portrait Do Q\n";
 $write=static function(array $row,int $size,string $color,int $step)use(&$body,&$pages,&$y,$start):void{
  if($y<65){$pages[]=$body;$body=$start();$y=749;}
  if($row){
   $hex=implode('',array_map(static fn(array $item):string=>sprintf('%04X',$item[0]),$row));
   $body.="BT ".$color." rg /F1 ".$size." Tf 62 ".$y." Td <".$hex."> Tj ET\n";
  }
  $y-=$step;
 };
 foreach($wrap('SÁIKES',10) as $row)$write($row,10,'0.55 0.87 0.80',36);
 foreach($nameRows as $row)$write($row,27,'1 1 1',32);
 foreach($headlineRows as $row)$write($row,13,'0.77 0.87 0.93',18);
 $y=$bottom-19;
 foreach($sections as [$label,$value]){
  if($y<114){$pages[]=$body;$body=$start();$y=749;}
  $y-=14;
  $body.='0.73 0.78 0.82 RG 0.55 w 62 '.($y+15).' m 530 '.($y+15)." l S\n";
  foreach($wrap($label,13,468) as $row)$write($row,13,'0.10 0.34 0.31',23);
  foreach($wrap($value,11,468) as $row)$write($row,11,'0.12 0.15 0.22',17);
 }
 $pages[]=$body;$kids=[];
 foreach($pages as $page){
  $id=count($objects);$ref=$id+1;
  $kids[]=$id.' 0 R';
  $objects[]='<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595.28 841.89] /Resources << /Font << /F1 3 0 R >> '.($photo===null?'':'/XObject << /Portrait 9 0 R >> ').'>> /Contents '.$ref.' 0 R >>';
  $objects[]=$stream($page);
 }
 $objects[2]='<< /Type /Pages /Count '.count($kids).' /Kids ['.implode(' ',$kids).'] >>';
 $output="%PDF-1.7\n%\xE2\xE3\xCF\xD3\n";$offsets=[0];
 foreach(array_slice($objects,1,null,true) as $id=>$obj){
  $offsets[]=strlen($output);$output.=$id." 0 obj\n".$obj."\nendobj\n";
 }
 $xref=strlen($output);$len=count($offsets);
 $output.="xref\n0 ".$len."\n0000000000 65535 f \n";
 foreach(array_slice($offsets,1) as $offset)$output.=sprintf('%010d 00000 n ',$offset)."\n";
 return $output."trailer\n<< /Size ".$len." /Root 1 0 R >>\nstartxref\n".$xref."\n%%EOF\n";
}
