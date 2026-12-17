<?php
declare(strict_types=1);

namespace TestFixtures;

use Core\Request;
use Core\Response;

class TestController
{
    public function index(Request $request): Response
    {
        return Response::json(['page' => 'index']);
    }

    public function show(Request $request, string $id): Response
    {
        return Response::json(['id' => $id]);
    }

    public function store(Request $request): Response
    {
        return Response::json(['created' => true, 'input' => $request->all()], 201);
    }
}