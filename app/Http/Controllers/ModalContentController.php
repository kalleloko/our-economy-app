<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Container\Container;

class ModalContentController extends Controller
{

    private function callController($controller, $method, $params = [])
    {
        return method_exists($controller, $method) ?
            call_user_func_array([$controller, $method], $params) :
            '';
    }
    public function index()
    {
        [$controller, $method] = $this->parseCallback(request('controller'));
        return response([
            'body' => call_user_func_array([$controller, $method], request()->params)->render(),
            'title' => $this->callController($controller, 'getModalTitle', request()->params),
            'footer' => $this->callController($controller, 'getModalFooter', request()->params),
        ], 200)->header('Content-Type', 'text/html');
    }

    private function parseCallback($callback)
    {
        [$controllerName, $method] = explode('@', $callback);
        $controllerName = '\\App\\Http\\Controllers\\' . $controllerName;

        $app = Container::getInstance();
        // Resolve dependencies for the controller
        $controller = $app->makeWith($controllerName, []);

        return [$controller, $method];
    }
}
