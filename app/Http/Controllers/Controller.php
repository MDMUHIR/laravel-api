<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;

class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;

<<<<<<< HEAD
    public function success($message = null, $data = [])
    {
        return response()->json([
            'status' => true,
            'message' => $message,
            'data' => $data,
        ]);
    }

    /**
     * Error response. The HTTP status code is real (default 400) so clients can rely on it.
     */
    public function error($message = null, $code = 400, $data = [])
    {
        if (! is_int($code)) {
            $data = $code;
            $code = 400;
        }

        return response()->json([
            'status' => false,
            'message' => $message,
            'data' => $data,
        ], $code);
=======
    public function success($message = null, $data = []) {
        return response()->json([

            'status'    => true,
            'message'   => $message,
            'data'      => $data

        ]);
    }

    public function error($message = null, $data = []) {
        return response()->json([

            'status'    => false,
            'message'   => $message,
            'data'      => $data

        ]);
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225
    }
}
