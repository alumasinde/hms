<?php
// controllers/api/ApiV1Tokens.php
// Token administration over the API itself (scoped to manage_api_tokens).

class ApiV1Tokens extends ApiV1Base
{
    public function index()
    {
        if (!$this->requirePerm('manage_api_tokens')) return;

        $stmt = $this->pdo->prepare(
            "SELECT id, name, token_prefix, scopes, rate_limit,
                    last_used_at, last_used_ip, expires_at, revoked_at, created_at
             FROM api_tokens WHERE organization_id = :o ORDER BY created_at DESC"
        );
        $stmt->execute(['o' => ApiAuth::organizationId()]);
        $this->ok($stmt->fetchAll());
    }

    public function store()
    {
        if (!$this->requirePerm('manage_api_tokens')) return;

        $b = $this->body();
        $name = trim($b['name'] ?? '');
        if ($name === '') {
            $this->error(422, 'validation', 'name is required');
            return;
        }

        $userId = (int)($b['user_id'] ?? 0) ?: ApiAuth::user()->id;
        $user = (new User())->find($userId);
        if (!$user || (int)$user->organization_id !== ApiAuth::organizationId()) {
            $this->error(422, 'validation', 'valid user_id in your organization is required');
            return;
        }

        $scopes = null;
        if (isset($b['scopes']) && is_array($b['scopes'])) {
            $scopes = json_encode(array_values(array_map('strval', $b['scopes'])));
        }

        $token = 'hms_' . bin2hex(random_bytes(24));
        $hash = hash('sha256', $token);

        $this->pdo->prepare(
            "INSERT INTO api_tokens
             (organization_id, user_id, name, token_hash, token_prefix, scopes,
              rate_limit, expires_at, created_by)
             VALUES (:o, :u, :n, :h, :p, :s, :r, :e, :c)"
        )->execute([
            'o' => ApiAuth::organizationId(),
            'u' => $userId,
            'n' => $name,
            'h' => $hash,
            'p' => substr($token, 0, 12),
            's' => $scopes,
            'r' => max(1, (int)($b['rate_limit'] ?? 240)),
            'e' => ($b['expires_at'] ?? '') ?: null,
            'c' => ApiAuth::user()->id,
        ]);
        $id = (int)$this->pdo->lastInsertId();

        Audit::log('api.token_created', "API token '$name' for user #$userId");
        $this->created([
            'id' => $id,
            'name' => $name,
            'token' => $token,
            'note' => 'Store this token securely; it is shown only once.',
        ]);
    }

    /** DELETE /tokens/{id} — revoke a token */
    public function destroy($id)
    {
        if (!$this->requirePerm('manage_api_tokens')) return;

        $stmt = $this->pdo->prepare(
            "UPDATE api_tokens SET revoked_at = NOW()
             WHERE id = :id AND organization_id = :o AND revoked_at IS NULL"
        );
        $stmt->execute(['id' => $id, 'o' => ApiAuth::organizationId()]);

        if ($stmt->rowCount() === 0) {
            $this->notFound('Token');
            return;
        }
        Audit::log('api.token_revoked', "API token #$id revoked");
        $this->ok(['revoked' => true, 'id' => $id]);
    }
}
