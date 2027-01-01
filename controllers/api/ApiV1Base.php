<?php
// controllers/api/ApiV1Base.php
// Shared envelope, pagination, authz and input helpers for API v1.

class ApiV1Base
{
    protected $pdo;

    public function __construct()
    {
        $this->pdo = Database::getInstance();
    }

    protected function ok($data, $meta = [])
    {
        $out = ['data' => $data];
        if ($meta) {
            $out['meta'] = $meta;
        }
        echo json_encode($out);
    }

    protected function created($data)
    {
        http_response_code(201);
        $this->ok($data);
    }

    protected function error($status, $code, $message)
    {
        http_response_code($status);
        echo json_encode(['error' => ['code' => $code, 'message' => $message]]);
    }

    protected function requirePerm($key)
    {
        if (!ApiAuth::can($key)) {
            $this->error(403, 'forbidden', "Missing permission: $key");
            return false;
        }
        return true;
    }

    protected function body()
    {
        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true);
        return is_array($data) ? $data : (array)$_POST;
    }

    protected function pageParams()
    {
        $page = max(1, (int)($_GET['page'] ?? 1));
        $per = min(100, max(1, (int)($_GET['per_page'] ?? 20)));
        return [$page, $per, ($page - 1) * $per];
    }

    /**
     * Run a paginated query. $where is a clause with :named params.
     * Returns [rows, meta].
     */
    protected function paginate($table, $where, $params, $order = 'created_at DESC', $columns = '*')
    {
        list($page, $per, $offset) = $this->pageParams();

        $count = $this->pdo->prepare("SELECT COUNT(*) AS c FROM $table $where");
        $count->execute($params);
        $total = (int)$count->fetch()->c;

        $sql = "SELECT $columns FROM $table $where ORDER BY $order LIMIT :lim OFFSET :off";
        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue(':' . $k, $v);
        }
        $stmt->bindValue(':lim', $per, PDO::PARAM_INT);
        $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [$stmt->fetchAll(), [
            'page' => $page,
            'per_page' => $per,
            'total' => $total,
            'pages' => (int)ceil($total / $per),
        ]];
    }

    protected function orgId()
    {
        return ApiAuth::organizationId();
    }

    protected function notFound($what = 'Resource')
    {
        $this->error(404, 'not_found', "$what not found");
    }

    public function index()
    {
        $this->error(405, 'method_not_allowed', 'Not supported');
    }

    public function show($id)
    {
        $this->error(405, 'method_not_allowed', 'Not supported');
    }

    public function store()
    {
        $this->error(405, 'method_not_allowed', 'Not supported');
    }

    public function update($id)
    {
        $this->error(405, 'method_not_allowed', 'Not supported');
    }

    public function destroy($id)
    {
        $this->error(405, 'method_not_allowed', 'Not supported');
    }
}
