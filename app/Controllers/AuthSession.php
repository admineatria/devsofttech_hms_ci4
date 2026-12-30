<?php

namespace App\Controllers;

class AuthSession extends BaseController
{
    public function status()
    {
        $loggedIn = function_exists('auth') && auth()->loggedIn();
        if (session_status() === PHP_SESSION_ACTIVE) {
            @session_write_close();
        }

        if (! $loggedIn) {
            return $this->response->setStatusCode(401)->setJSON([
                'active' => false,
                'login_url' => base_url('login'),
            ]);
        }

        return $this->response->setJSON([
            'active' => true,
            'checked_at' => date('Y-m-d H:i:s'),
        ]);
    }
}