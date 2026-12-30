<?php
require_once __DIR__.'/auth.php';

function contributionIniBytes(string $value): int {
    $value=trim($value);$number=(float)$value;
    return (int)($number*match(strtolower(substr($value,-1))){'g'=>1073741824,'m'=>1048576,'k'=>1024,default=>1});
}
function contributionUploadSettings(): array {
    $perFile=min(2*1048576,contributionIniBytes((string)ini_get('upload_max_filesize')) ?: 2*1048576);
    $post=contributionIniBytes((string)ini_get('post_max_size'));
    return ['max_images'=>5,'max_image_bytes'=>$perFile,'max_request_bytes'=>min(12*1048576,$post?:12*1048576),'max_pixels'=>12000000];
}
/** Charge multipart traffic even when image validation later fails; do not roll this budget back with the submission. */
function contributionUploadBudget(PDO $pdo,int $received): void {
    $key=hash('sha256','contribution-upload|'.($_SERVER['REMOTE_ADDR']??'unknown'));
    $received=min(max(0,$received),12*1048576);
    try{
        $pdo->beginTransaction();
        $pdo->prepare('INSERT IGNORE INTO dong_gop_upload_limits(bucket_key,window_start,bytes_received,requests)VALUES(?,NOW(),0,0)')->execute([$key]);
        $q=$pdo->prepare('SELECT bytes_received,requests,TIMESTAMPDIFF(SECOND,window_start,NOW()) AS age FROM dong_gop_upload_limits WHERE bucket_key=? FOR UPDATE');$q->execute([$key]);$row=$q->fetch();
        $expired=(int)$row['age']>=600;$bytes=$expired?0:(int)$row['bytes_received'];$requests=$expired?0:(int)$row['requests'];
        if($requests>=20||$bytes+$received>30*1048576){$pdo->rollBack();header('Retry-After: '.max(1,600-(int)$row['age']));jsonError('Dung lượng tải ảnh hoặc số lần gửi quá nhanh. Vui lòng chờ khoảng 10 phút rồi thử lại.',429);}
        $pdo->prepare('UPDATE dong_gop_upload_limits SET bytes_received=?,requests=?,window_start=IF(?,NOW(),window_start) WHERE bucket_key=?')->execute([$bytes+$received,$requests+1,$expired?1:0,$key]);
        $pdo->commit();
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
function contributionValidateImages(array $allFiles): array {
    if(!$allFiles)return [];
    if(array_diff(array_keys($allFiles),['images']))jsonError('Chỉ nhận ảnh ở mục Hình ảnh đính kèm.',422);
    $files=$allFiles['images']??[];
    if(!isset($files['name'])||!is_array($files['name']))jsonError('Danh sách ảnh không hợp lệ.',422);
    $settings=contributionUploadSettings();$out=[];$errors=[];
    $names=$files['name'];
    if(count($names)>5)jsonError('Mỗi đóng góp chỉ nhận tối đa 5 ảnh.',422,['image_errors'=>array_map(fn($i)=>['index'=>$i,'name'=>is_string($names[$i]??null)?$names[$i]:'Ảnh','message'=>'Vượt số lượng tối đa 5 ảnh.'],array_keys($names))]);
    foreach($names as $index=>$name){
        $label=is_string($name)?mb_substr(basename(str_replace('\\','/',$name)),0,255,'UTF-8'):'Ảnh không hợp lệ';
        $error=(int)($files['error'][$index]??UPLOAD_ERR_NO_FILE);
        if($error===UPLOAD_ERR_NO_FILE)continue;
        $message=null;$tmp=$files['tmp_name'][$index]??'';$size=(int)($files['size'][$index]??0);
        $ext=is_string($name)?strtolower(pathinfo($name,PATHINFO_EXTENSION)):'';
        $types=['jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp'];
        if(in_array($error,[UPLOAD_ERR_INI_SIZE,UPLOAD_ERR_FORM_SIZE],true)||$size>$settings['max_image_bytes'])$message='Ảnh vượt giới hạn 2 MB.';
        elseif($error!==UPLOAD_ERR_OK||!is_string($tmp)||!is_uploaded_file($tmp)||$size<1)$message='Tệp ảnh tải lên không đầy đủ hoặc không hợp lệ.';
        elseif(!isset($types[$ext]))$message='Chỉ nhận ảnh JPEG, PNG hoặc WebP.';
        else{
            $mime=(new finfo(FILEINFO_MIME_TYPE))->file($tmp);$info=@getimagesize($tmp);
            if($mime!==$types[$ext]||!$info||($info['mime']??'')!==$mime)$message='Nội dung thực tế không phải ảnh đúng định dạng.';
            elseif($info[0]<1||$info[1]<1||$info[0]>6000||$info[1]>6000||$info[0]*$info[1]>12000000)$message='Ảnh tối đa 6000 px mỗi chiều và 12 triệu điểm ảnh.';
            else{
                $decoded=match($mime){'image/jpeg'=>@imagecreatefromjpeg($tmp),'image/png'=>@imagecreatefrompng($tmp),'image/webp'=>@imagecreatefromwebp($tmp)};
                if(!$decoded)$message='Không thể đọc nội dung ảnh.';
                else{imagedestroy($decoded);$out[]=['tmp'=>$tmp,'name'=>$label,'ext'=>$ext==='jpeg'?'jpg':$ext,'mime'=>$mime,'size'=>$size,'width'=>$info[0],'height'=>$info[1],'sha256'=>hash_file('sha256',$tmp)];}
            }
        }
        if($message!==null)$errors[]=['index'=>$index,'name'=>$label,'message'=>$message];
    }
    if($errors)jsonError('Chưa gửi đóng góp. Vui lòng kiểm tra các ảnh được báo lỗi; nội dung nhập vẫn được giữ.',422,['image_errors'=>$errors]);
    return $out;
}
function contributionImageMetadata(PDO $pdo,int $id): array {
    $q=$pdo->prepare('SELECT id,ten_file_goc,mime,dung_luong_bytes,chieu_rong,chieu_cao,thu_tu FROM dong_gop_anh WHERE dong_gop_id=? ORDER BY thu_tu,id');$q->execute([$id]);return $q->fetchAll();
}
function contributionServeImage(PDO $pdo,int $imageId,string $method): never {
    $viewer=getAuthUser();
    if(!$viewer){$token=$_COOKIE['heritage_session']??'';if(is_string($token)&&$token!==''){$q=$pdo->prepare("SELECT id,vai_tro FROM nguoi_dung WHERE api_token=? AND trang_thai='active' AND (token_het_han IS NULL OR token_het_han>NOW()) LIMIT 1");$q->execute([$token]);$viewer=$q->fetch()?:null;}}
    if(!$viewer)jsonError('Vui lòng đăng nhập quản trị để xem ảnh đóng góp.',401);
    if($viewer['vai_tro']!=='admin')jsonError('Chỉ quản trị viên được xem ảnh đóng góp.',403);
    $q=$pdo->prepare('SELECT a.* FROM dong_gop_anh a JOIN dong_gop d ON d.id=a.dong_gop_id WHERE a.id=?');$q->execute([$imageId]);$row=$q->fetch();
    if(!$row||!preg_match('~^uploads/contributions/[a-f0-9]{32}\.(jpg|png|webp)$~D',$row['duong_dan']))jsonError('Không tìm thấy ảnh đóng góp.',404);
    $root=realpath(dirname(__DIR__,2).'/uploads/contributions');$path=realpath(dirname(__DIR__,2).'/'.$row['duong_dan']);
    if(!$root||!$path||!str_starts_with($path,$root.DIRECTORY_SEPARATOR)||!is_file($path)||!in_array($row['mime'],['image/jpeg','image/png','image/webp'],true))jsonError('Ảnh không còn trên máy chủ.',404);
    header('Content-Type: '.$row['mime']);header('Content-Disposition: inline');header('Content-Length: '.filesize($path));header('Cache-Control: private, no-store');header('X-Content-Type-Options: nosniff');
    if($method!=='HEAD')readfile($path);
    exit;
}
