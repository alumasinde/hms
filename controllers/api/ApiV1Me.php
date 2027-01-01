<?php
// controllers/api/ApiV1Me.php

class ApiV1Me extends ApiV1Base
{
    public function index()
    {
        $token = ApiAuth::token();
        $this->ok([
            'user' => ApiAuth::user(),
            'organization_id' => ApiAuth::organizationId(),
            'token' => [
                'id' => (int)$token->id,
                'name' => $token->name,
                'prefix' => $token->token_prefix,
                'scopes' => $token->scopes ? json_decode($token->scopes, true) : null,
                'rate_limit' => (int)$token->rate_limit,
                'expires_at' => $token->expires_at,
            ]
        ]);
    }
}
