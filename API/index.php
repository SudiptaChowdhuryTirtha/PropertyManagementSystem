<?php
// PHP 8+ with PDO_SQLite. Configure ADMIN_USERNAME, ADMIN_PASSWORD and DB_PATH in the server environment.
declare(strict_types=1);
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function respond(array $data, int $status = 200): never {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}
function body(): array {
    $data = json_decode(file_get_contents('php://input') ?: '{}', true);
    return is_array($data) ? $data : [];
}
function requireUser(?string $role = null): array {
    $user = $_SESSION['user'] ?? null;
    if (!$user) respond(['error' => 'Please sign in to continue.'], 401);
    if ($role && $user['role'] !== $role && $user['role'] !== 'admin') respond(['error' => 'You are not allowed to do that.'], 403);
    return $user;
}

try {
    $dbPath = getenv('DB_PATH') ?: __DIR__ . '/../data/property-management.sqlite';
    if (!is_dir(dirname($dbPath))) mkdir(dirname($dbPath), 0775, true);
    $db = new PDO('sqlite:' . $dbPath, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    $db->exec('PRAGMA foreign_keys = ON');
    $db->exec("CREATE TABLE IF NOT EXISTS users (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, email TEXT NOT NULL UNIQUE, phone TEXT NOT NULL DEFAULT '', password_hash TEXT NOT NULL, role TEXT NOT NULL CHECK(role IN ('renter','owner')), created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)");
    $db->exec("CREATE TABLE IF NOT EXISTS properties (id INTEGER PRIMARY KEY AUTOINCREMENT, owner_id INTEGER NULL REFERENCES users(id) ON DELETE SET NULL, title TEXT NOT NULL, location TEXT NOT NULL, type TEXT NOT NULL, price INTEGER NOT NULL, beds INTEGER NOT NULL DEFAULT 0, baths INTEGER NOT NULL DEFAULT 0, area INTEGER NOT NULL DEFAULT 0, image TEXT NOT NULL DEFAULT 'HOME/image/1.jpg', description TEXT NOT NULL DEFAULT '', is_new INTEGER NOT NULL DEFAULT 1, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)");
    $db->exec("CREATE TABLE IF NOT EXISTS favorites (user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE, property_id INTEGER NOT NULL REFERENCES properties(id) ON DELETE CASCADE, PRIMARY KEY(user_id, property_id))");
    $db->exec("CREATE TABLE IF NOT EXISTS appointments (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE, property_id INTEGER NOT NULL REFERENCES properties(id) ON DELETE CASCADE, date TEXT NOT NULL, time TEXT NOT NULL, note TEXT NOT NULL DEFAULT '', status TEXT NOT NULL DEFAULT 'Pending' CHECK(status IN ('Pending','Approved','Rejected')), created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)");
    if ((int)$db->query('SELECT COUNT(*) FROM properties')->fetchColumn() === 0) {
        $seed = [
          ['Modern Family Apartment','Dhanmondi, Dhaka','apartment',35000,3,2,1430,'HOME/image/1.jpg','A bright, well-ventilated home close to schools and shops.',1],
          ['Luxury Duplex House','Gulshan, Dhaka','house',86000,5,4,2600,'HOME/image/2.jpg','A spacious duplex with room for the whole family.',0],
          ['Cozy Studio Flat','Banani, Dhaka','studio',18000,1,1,620,'HOME/image/3.jpg','A calm, well-connected studio in the heart of the city.',1],
          ['Green View Apartment','Dhanmondi, Dhaka','apartment',42000,3,2,1500,'HOME/image/4.jpg','A light-filled apartment with a peaceful view.',1],
          ['Spacious Corner House','Uttara, Dhaka','house',86000,5,4,2600,'HOME/image/5.jpg','A generous family home near local amenities.',1],
          ['Lakeview Residence','Gulshan, Dhaka','apartment',55000,3,2,1720,'HOME/image/6.jpg','Comfortable modern living in a popular neighborhood.',1],
          ['Bright City Apartment','Mirpur, Dhaka','apartment',28000,2,2,1100,'HOME/image/7.jpg','An inviting apartment with a practical layout.',0],
          ['Riverside Family Home','Uttara, Dhaka','house',48000,4,3,2100,'HOME/image/8.jpg','A quiet home with space to relax and entertain.',1]
        ];
        $insert = $db->prepare('INSERT INTO properties (title,location,type,price,beds,baths,area,image,description,is_new) VALUES (?,?,?,?,?,?,?,?,?,?)');
        foreach ($seed as $p) $insert->execute($p);
    }

    $method = $_SERVER['REQUEST_METHOD'];
    $input = body();
    $action = $_GET['action'] ?? ($input['action'] ?? '');

    if ($action === 'properties' && $method === 'GET') {
        $user = $_SESSION['user'] ?? null;
        $sql = 'SELECT p.*, u.name AS owner_name FROM properties p LEFT JOIN users u ON u.id=p.owner_id ORDER BY p.created_at DESC, p.id DESC';
        $rows = $db->query($sql)->fetchAll();
        respond(['properties' => $rows, 'user' => $user]);
    }
    if ($action === 'register' && $method === 'POST') {
        $name = trim((string)($input['name'] ?? ''));
        $email = strtolower(trim((string)($input['email'] ?? '')));
        $phone = trim((string)($input['phone'] ?? ''));
        $password = (string)($input['password'] ?? '');
        $role = (string)($input['role'] ?? 'renter');
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8 || !in_array($role, ['renter','owner'], true)) respond(['error' => 'Enter a name, valid email, role and password of at least 8 characters.'], 422);
        try {
            $stmt = $db->prepare('INSERT INTO users (name,email,phone,password_hash,role) VALUES (?,?,?,?,?)');
            $stmt->execute([$name,$email,$phone,password_hash($password,PASSWORD_DEFAULT),$role]);
        } catch (PDOException $e) { respond(['error' => 'An account with that email already exists.'], 409); }
        respond(['message' => 'Account created. You can now sign in.'], 201);
    }
    if ($action === 'login' && $method === 'POST') {
        $identity = strtolower(trim((string)($input['email'] ?? '')));
        $password = (string)($input['password'] ?? '');
        $adminName = getenv('ADMIN_USERNAME') ?: 'admin';
        $adminPassword = getenv('ADMIN_PASSWORD') ?: '';
        if ($identity === strtolower($adminName) && $adminPassword !== '' && hash_equals($adminPassword, $password)) {
            session_regenerate_id(true);
            $_SESSION['user'] = ['id' => 0, 'name' => 'Administrator', 'email' => $adminName, 'phone' => '', 'role' => 'admin'];
            respond(['user' => $_SESSION['user']]);
        }
        $stmt = $db->prepare('SELECT id,name,email,phone,password_hash,role FROM users WHERE email=?');
        $stmt->execute([$identity]);
        $user = $stmt->fetch();
        if (!$user || !password_verify($password, $user['password_hash'])) respond(['error' => 'Email or password is incorrect.'], 401);
        unset($user['password_hash']);
        session_regenerate_id(true);
        $_SESSION['user'] = $user;
        respond(['user' => $user]);
    }
    if ($action === 'me' && $method === 'GET') respond(['user' => $_SESSION['user'] ?? null]);
    if ($action === 'logout' && $method === 'POST') { $_SESSION = []; session_destroy(); respond(['message' => 'Signed out.']); }

    if ($action === 'favorites') {
        $user = requireUser('renter');
        if ($method === 'GET') {
            $stmt = $db->prepare('SELECT property_id FROM favorites WHERE user_id=?'); $stmt->execute([$user['id']]);
            respond(['favorites' => array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN))]);
        }
        if ($method === 'POST') {
            $id = (int)($input['property_id'] ?? 0);
            $stmt = $db->prepare('SELECT 1 FROM favorites WHERE user_id=? AND property_id=?'); $stmt->execute([$user['id'],$id]);
            if ($stmt->fetchColumn()) { $stmt=$db->prepare('DELETE FROM favorites WHERE user_id=? AND property_id=?'); $stmt->execute([$user['id'],$id]); respond(['saved'=>false]); }
            $stmt=$db->prepare('INSERT OR IGNORE INTO favorites(user_id,property_id) VALUES(?,?)'); $stmt->execute([$user['id'],$id]); respond(['saved'=>true]);
        }
    }
    if ($action === 'appointments') {
        $user = requireUser();
        if ($method === 'GET') {
            $sql = 'SELECT a.*,p.title AS property,u.name AS renter,u.email FROM appointments a JOIN properties p ON p.id=a.property_id JOIN users u ON u.id=a.user_id';
            $args=[];
            if ($user['role'] === 'renter') { $sql .= ' WHERE a.user_id=?'; $args[]=$user['id']; }
            elseif ($user['role'] === 'owner') { $sql .= ' WHERE p.owner_id=?'; $args[]=$user['id']; }
            $sql .= ' ORDER BY a.created_at DESC';
            $stmt=$db->prepare($sql); $stmt->execute($args); respond(['appointments'=>$stmt->fetchAll()]);
        }
        if ($method === 'POST' && $user['role'] === 'renter') {
            $property=(int)($input['property_id']??0); $date=(string)($input['date']??''); $time=trim((string)($input['time']??'')); $note=trim((string)($input['note']??''));
            if (!$property || !preg_match('/^\d{4}-\d{2}-\d{2}$/',$date) || $date < date('Y-m-d') || $time==='' || mb_strlen($note)>100) respond(['error'=>'Choose a property, a future date and a time. Notes are limited to 100 characters.'],422);
            $stmt=$db->prepare('SELECT 1 FROM properties WHERE id=?'); $stmt->execute([$property]); if (!$stmt->fetchColumn()) respond(['error'=>'That property is no longer available.'],404);
            $stmt=$db->prepare('INSERT INTO appointments(user_id,property_id,date,time,note) VALUES(?,?,?,?,?)'); $stmt->execute([$user['id'],$property,$date,$time,$note]); respond(['message'=>'Visit request submitted.'],201);
        }
        if ($method === 'PATCH' && in_array($user['role'],['owner','admin'],true)) {
            $id=(int)($input['id']??0); $status=(string)($input['status']??'');
            if (!in_array($status,['Approved','Rejected'],true)) respond(['error'=>'Invalid appointment status.'],422);
            $sql='UPDATE appointments SET status=? WHERE id=?'; $args=[$status,$id];
            if ($user['role']==='owner') { $sql.=' AND property_id IN (SELECT id FROM properties WHERE owner_id=?)'; $args[]=$user['id']; }
            $stmt=$db->prepare($sql); $stmt->execute($args); if (!$stmt->rowCount()) respond(['error'=>'Appointment not found or not permitted.'],404); respond(['message'=>'Appointment updated.']);
        }
    }
    if ($action === 'users') {
        $user=requireUser('admin');
        if ($method==='GET') { $rows=$db->query('SELECT id,name,email,phone,role,created_at FROM users ORDER BY created_at DESC')->fetchAll(); respond(['users'=>$rows]); }
        if ($method==='DELETE') { $id=(int)($_GET['id']??0); $stmt=$db->prepare('DELETE FROM users WHERE id=?'); $stmt->execute([$id]); respond(['message'=>'User removed.']); }
    }
    if ($action === 'property') {
        $user=requireUser('owner');
        if ($method==='POST') {
            $p=$input;
            $title=trim((string)($p['title']??'')); $location=trim((string)($p['location']??'')); $price=(int)($p['price']??0); $beds=(int)($p['beds']??0); $baths=(int)($p['baths']??0); $area=(int)($p['area']??0);
            if ($title==='' || $location==='' || $price<1 || $beds<0 || $baths<0 || $area<1) respond(['error'=>'Complete all required property details with valid values.'],422);
            $values=[$title,$location,(string)($p['type']??'apartment'),$price,$beds,$baths,$area,trim((string)($p['image']??'HOME/image/1.jpg')) ?: 'HOME/image/1.jpg',trim((string)($p['description']??'')),!empty($p['is_new'])?1:0,$user['id']];
            $stmt=$db->prepare('INSERT INTO properties(title,location,type,price,beds,baths,area,image,description,is_new,owner_id) VALUES(?,?,?,?,?,?,?,?,?,?,?)'); $stmt->execute($values); respond(['id'=>(int)$db->lastInsertId()],201);
        }
        $id=(int)($input['id']??$_GET['id']??0);
        if ($method==='PUT') {
            $p=$input; $values=[trim((string)($p['title']??'')),trim((string)($p['location']??'')),(string)($p['type']??'apartment'),(int)($p['price']??0),(int)($p['beds']??0),(int)($p['baths']??0),(int)($p['area']??0),trim((string)($p['image']??'HOME/image/1.jpg')) ?: 'HOME/image/1.jpg',trim((string)($p['description']??'')),!empty($p['is_new'])?1:0,$id];
            if ($values[0]==='' || $values[1]==='' || $values[3]<1 || $values[4]<0 || $values[5]<0 || $values[6]<1) respond(['error'=>'Complete all required property details with valid values.'],422);
            $sql='UPDATE properties SET title=?,location=?,type=?,price=?,beds=?,baths=?,area=?,image=?,description=?,is_new=? WHERE id=?'; $args=$values;
            if ($user['role']!=='admin') { $sql.=' AND owner_id=?'; $args[]=$user['id']; }
            $stmt=$db->prepare($sql); $stmt->execute($args); if(!$stmt->rowCount()) respond(['error'=>'Property not found or not permitted.'],404); respond(['message'=>'Property saved.']);
        }
        if ($method==='DELETE') { $sql='DELETE FROM properties WHERE id=?'; $args=[$id]; if($user['role']!=='admin'){$sql.=' AND owner_id=?';$args[]=$user['id'];} $stmt=$db->prepare($sql);$stmt->execute($args);if(!$stmt->rowCount())respond(['error'=>'Property not found or not permitted.'],404);respond(['message'=>'Property removed.']); }
    }
    respond(['error'=>'Unknown action or unsupported method.'],404);
} catch (Throwable $e) {
    error_log((string)$e);
    respond(['error'=>'Server error. Check PHP configuration and logs.'],500);
}
