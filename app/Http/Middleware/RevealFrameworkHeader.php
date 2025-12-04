<?php

namespace App\Http\Middleware;

use Closure;

class RevealFrameworkHeader
{
    public function handle($request, Closure $next)
    {
        // সেশন টাচ (যাতে laravel_session কুকি সব পেজেই লেখা হয়)
        if (!session()->has('__detect')) {
            session()->put('__detect', true);
        }

        $response = $next($request);

        // কাস্টম হেডার দিন
        $response->headers->set('X-Framework', 'Laravel');

        // চাইলে (ইচ্ছামতো) X-Powered-By ওভাররাইড করতে পারেন:
        // $response->headers->set('X-Powered-By', 'Laravel');

        return $response;
    }
}
