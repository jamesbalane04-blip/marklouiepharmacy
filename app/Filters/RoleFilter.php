<?php

namespace App\Filters;

use App\Libraries\AccessControl;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $user = (new AccessControl())->currentUser();
        if ($user === null) {
            return redirect()->to('/')->with('error', 'Sign in with an active account to continue.');
        }

        if (! in_array($user['role'], $arguments ?? [], true)) {
            return redirect()->to('/')->with('error', 'Your account does not have permission to perform this action.');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
