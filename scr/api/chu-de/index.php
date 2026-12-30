<?php
/** Chủ đề: public reads, admin-only management; existing chu_de IDs are retained. */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../helpers/delete_guard.php';
setCorsHeaders();
$method = $_SERVER['REQUEST_METHOD'];
$id = (int)($_GET['id'] ?? 0);
$action = $_GET['action'] ?? '';
$pdo = getDB();

function topicInput(array $body, bool $creating): array {
    $clean=[];
    foreach (['ma_chu_de'=>50,'ten_chu_de'=>150,'mo_ta'=>16000,'anh_dai_dien'=>500,'icon'=>50] as $field=>$limit) {
        $required=in_array($field,['ma_chu_de','ten_chu_de'],true);
        if (!array_key_exists($field,$body)) {
            if ($creating && $required) jsonError("Thiếu trường bắt buộc: $field",422);
            continue;
        }
        if (!is_string($body[$field]) && !(!$required && $body[$field]===null)) jsonError("Giá trị không hợp lệ: $field",422);
        $value=trim((string)$body[$field]);
        if ($required && $value==='') jsonError("Không được để trống: $field",422);
        if (mb_strlen($value,'UTF-8')>$limit) jsonError("Trường $field vượt quá $limit ký tự.",422);
        if ($field==='anh_dai_dien' && $value!=='' &&
            !preg_match('~^uploads/[a-zA-Z0-9_./-]+\.(?:jpe?g|png|webp)$~iD',$value) &&
            !(filter_var($value,FILTER_VALIDATE_URL) && strtolower((string)parse_url($value,PHP_URL_SCHEME))==='https' && !parse_url($value,PHP_URL_USER)))
            jsonError('Đường dẫn ảnh không hợp lệ.',422);
        if ($field==='anh_dai_dien' && str_contains($value,'..')) jsonError('Đường dẫn ảnh không hợp lệ.',422);
        $clean[$field]=$value===''?null:$value;
    }
    if (isset($clean['ma_chu_de']) && !preg_match('/^[a-z0-9_-]+$/D',$clean['ma_chu_de']))
        jsonError('Mã chủ đề chỉ gồm chữ thường không dấu, số, gạch ngang hoặc gạch dưới.',422);
    if (array_key_exists('loai_hinh',$body)) {
        if (!in_array($body['loai_hinh'],['phi_vat_the','vat_the','tri_thuc'],true)) jsonError('Loại hình không hợp lệ.',422);
        $clean['loai_hinh']=$body['loai_hinh'];
    } elseif ($creating) jsonError('Thiếu loại hình di sản.',422);
    if (array_key_exists('trang_thai',$body)) {
        if (!in_array($body['trang_thai'],[0,1,'0','1'],true)) jsonError('Trạng thái không hợp lệ.',422);
        $clean['trang_thai']=(int)$body['trang_thai'];
    }
    if (array_key_exists('thu_tu',$body)) {
        $value=filter_var($body['thu_tu'],FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>65535]]);
        if ($value===false) jsonError('Thứ tự hiển thị không hợp lệ.',422);
        $clean['thu_tu']=$value;
    }
    return $clean;
}
function topicIniBytes(string $value): int {
    if (!preg_match('/^(\d+)([KMG]?)$/i',trim($value),$m)) return 0;
    return (int)$m[1]*[''=>1,'K'=>1024,'M'=>1048576,'G'=>1073741824][strtoupper($m[2])];
}

if ($method==='GET') {
    $adminNewest = ($_GET['admin_order'] ?? '') === 'created';
    if ($adminNewest) requireSuperAdmin();
    $orderSql = $adminNewest ? 'c.created_at DESC, c.id DESC' : 'c.thu_tu ASC,c.ten_chu_de ASC';
    $admin=(getAuthUser()['vai_tro']??'')==='admin';
    $state=$_GET['trang_thai']??'1';
    if (!in_array($state,['-1','0','1'],true)) jsonError('Trạng thái lọc không hợp lệ.',422);
    if ($state!=='1') requireSuperAdmin();
    $where=[];$params=[];
    if ($id>0) { $where[]='c.id=?';$params[]=$id; if (!$admin) $where[]='c.trang_thai=1'; }
    elseif ($state!=='-1') { $where[]='c.trang_thai=?';$params[]=(int)$state; }
    $type=$_GET['loai_hinh']??'';
    if ($type!=='') {
        if (!in_array($type,['phi_vat_the','vat_the','tri_thuc'],true)) jsonError('Loại hình không hợp lệ.',422);
        $where[]='c.loai_hinh=?';$params[]=$type;
    }
    $keyword=trim((string)($_GET['q']??''));
    if ($keyword!=='') { $where[]='(c.ma_chu_de LIKE ? OR c.ten_chu_de LIKE ? OR c.mo_ta LIKE ?)';array_push($params,"%$keyword%","%$keyword%","%$keyword%"); }
    $whereSql=$where?implode(' AND ',$where):'1=1';
    $count=$pdo->prepare("SELECT COUNT(*) FROM chu_de c WHERE $whereSql");$count->execute($params);$total=(int)$count->fetchColumn();
    $page=max(1,(int)($_GET['page']??1));$perPage=min(100,max(1,(int)($_GET['per_page']??100)));$offset=($page-1)*$perPage;
    $refs=$admin?", (SELECT COUNT(*) FROM tu_lieu a WHERE a.chu_de_id=c.id) AS so_luong_tham_chieu":'';
    $stmt=$pdo->prepare("SELECT c.*, COUNT(t.id) AS so_luong_tu_lieu $refs FROM chu_de c
        LEFT JOIN tu_lieu t ON t.chu_de_id=c.id AND t.trang_thai='da_xuat_ban' AND t.cap_do_truy_cap='open_access'
        WHERE $whereSql GROUP BY c.id ORDER BY $orderSql" . ($id>0?'':" LIMIT $perPage OFFSET $offset"));
    $stmt->execute($params);$rows=$stmt->fetchAll();
    if ($id>0) { if (!$rows) jsonError('Không tìm thấy chủ đề.',404);jsonOk(['data'=>$rows[0]]); }
    jsonOk(['data'=>$rows,'total'=>$total,'pagination'=>paginate($total,$page,$perPage)]);
}
if ($method==='POST') {
    requireSuperAdmin();
    if ($action === 'upload-image') {
        $maxBytes = 10 * 1024 * 1024;
        $postMaxBytes = topicIniBytes((string)ini_get('post_max_size'));
        if ($postMaxBytes > 0 && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > $postMaxBytes)
            jsonError('Yêu cầu vượt giới hạn post_max_size của PHP (' . ini_get('post_max_size') . ').', 413);
        if ($id <= 0) jsonError('Thiếu ID chủ đề hợp lệ.', 422);
        if (!isset($_FILES['image'])) jsonError('Vui lòng chọn ảnh JPEG, PNG hoặc WebP.', 422);
        $file = $_FILES['image'];
        if (in_array((int)$file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true))
            jsonError('Ảnh vượt giới hạn upload_max_filesize của PHP (' . ini_get('upload_max_filesize') . ').', 413);
        if ((int)$file['error'] !== UPLOAD_ERR_OK) jsonError('Tải ảnh thất bại. Vui lòng chọn lại tệp.', 422);
        if (!is_string($file['name'] ?? null) || !is_string($file['tmp_name'] ?? null) ||
            !is_uploaded_file($file['tmp_name'])) jsonError('Tệp tải lên không hợp lệ.', 422);
        $size = (int)($file['size'] ?? 0);
        if ($size <= 0 || $size > $maxBytes) jsonError('Ảnh phải có dung lượng từ 1 byte đến 10 MB.', 413);
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg',
                    'png' => 'image/png', 'webp' => 'image/webp'];
        if (!isset($allowed[$extension])) jsonError('Chỉ hỗ trợ ảnh JPEG, PNG hoặc WebP.', 422);
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $dimensions = @getimagesize($file['tmp_name']);
        if ($mime !== $allowed[$extension] || !is_array($dimensions) ||
            ($dimensions['mime'] ?? '') !== $allowed[$extension] ||
            ($dimensions[0] ?? 0) < 1 || ($dimensions[1] ?? 0) < 1 ||
            ($dimensions[0] ?? 0) * ($dimensions[1] ?? 0) > 20000000)
            jsonError('Nội dung ảnh không đúng định dạng hoặc kích thước ảnh quá lớn.', 422);

        $uploadDir = __DIR__ . '/../../uploads/topics/';
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true))
            jsonError('Không thể tạo thư mục lưu ảnh.', 500);
        $storedExt = $extension === 'jpeg' ? 'jpg' : $extension;
        $relativePath = 'uploads/topics/' . bin2hex(random_bytes(16)) . '.' . $storedExt;
        $destination = __DIR__ . '/../../' . $relativePath;
        try {
            $pdo->beginTransaction();
            $locked = $pdo->prepare('SELECT id FROM chu_de WHERE id = ? FOR UPDATE');
            $locked->execute([$id]);
            if (!$locked->fetchColumn()) { $pdo->rollBack(); jsonError('Không tìm thấy chủ đề.', 404); }
            if (!move_uploaded_file($file['tmp_name'], $destination))
                throw new RuntimeException('Không thể chuyển tệp tải lên.');
            $pdo->prepare('UPDATE chu_de SET anh_dai_dien = ? WHERE id = ?')
                ->execute([$relativePath, $id]);
            $pdo->commit();
            jsonOk(['message' => 'Đã tải và lưu ảnh đại diện.', 'anh_dai_dien' => $relativePath]);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if (is_file($destination)) unlink($destination);
            error_log('Topic image upload failed: ' . $e->getMessage());
            jsonError('Không thể lưu ảnh đại diện. Vui lòng thử lại.', 500);
        }
    }

    if ($action!=='') jsonError('Thao tác không hợp lệ.',404);
    $body=topicInput(getJsonBody(),true);
    $body += ['mo_ta'=>null,'icon'=>'category','anh_dai_dien'=>null,'thu_tu'=>0,'trang_thai'=>1];
    try {
        $columns=array_keys($body);
        $stmt=$pdo->prepare('INSERT INTO chu_de (`'.implode('`,`',$columns).'`) VALUES ('.implode(',',array_fill(0,count($body),'?')).')');
        $stmt->execute(array_values($body));
        jsonOk(['message'=>'Thêm chủ đề thành công.','id'=>(int)$pdo->lastInsertId()],201);
    } catch (PDOException $e) {
        if ($e->getCode()==='23000') jsonError('Mã chủ đề đã tồn tại.',409);
        error_log('Topic create failed: '.$e->getMessage());jsonError('Không thể thêm chủ đề.',500);
    }
}
if ($method==='PUT') {
    requireSuperAdmin();
    if ($id<=0) jsonError('Thiếu ID chủ đề hợp lệ.',422);
    $body=topicInput(getJsonBody(),false);
    if (!$body) jsonError('Không có dữ liệu cần cập nhật.',422);
    try {
        $pdo->beginTransaction();
        $stmt=$pdo->prepare('SELECT id FROM chu_de WHERE id=? FOR UPDATE');$stmt->execute([$id]);
        if (!$stmt->fetchColumn()) { $pdo->rollBack();jsonError('Không tìm thấy chủ đề.',404); }
        $fields=array_map(fn($f)=>"`$f`=?",array_keys($body));$params=array_values($body);$params[]=$id;
        $pdo->prepare('UPDATE chu_de SET '.implode(',',$fields).' WHERE id=?')->execute($params);
        $pdo->commit();jsonOk(['message'=>'Cập nhật chủ đề thành công.']);
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ($e->getCode()==='23000') jsonError('Mã chủ đề đã tồn tại.',409);
        error_log('Topic update failed: '.$e->getMessage());jsonError('Không thể cập nhật chủ đề.',500);
    }
}
// No hard delete: preserve existing IDs and category links. Referenced topics can be hidden via PUT.
if ($method === 'DELETE') { deleteCategory($pdo, 'chu_de', $id, 'chủ đề'); }

jsonError('Phương thức không hỗ trợ.',405);
