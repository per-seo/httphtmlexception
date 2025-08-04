<?php

declare(strict_types=1);

namespace PerSeo\Middleware\HttpException\Html\Test;

use PHPUnit\Framework\TestCase;
use PerSeo\Middleware\HttpException\Html\HttpExceptionMiddleware;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\StreamInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Container\ContainerInterface;
use Slim\App;
use Slim\Exception\HttpException;
use Slim\Views\Twig;

class HttpExceptionMiddlewareTest extends TestCase
{
    private $app;
    private $responseFactory;
    private $response;
    private $stream;
    private $middleware;
    private $container;
    private $twig;

    protected function setUp(): void
    {
        $this->app = $this->createMock(App::class);
        $this->responseFactory = $this->createMock(ResponseFactoryInterface::class);
        $this->response = $this->createMock(ResponseInterface::class);
        $this->stream = $this->createMock(StreamInterface::class);
        $this->container = $this->createMock(ContainerInterface::class);
        $this->twig = $this->createMock(Twig::class);
        
        $this->container->method('has')
            ->with('settings_global')
            ->willReturn(false);
            
        $this->middleware = new HttpExceptionMiddleware(
            $this->app,
            $this->responseFactory,
            $this->container,
            $this->twig
        );
    }

    public function testProcessSuccess(): void
    {
        $request = $this->createMock(ServerRequestInterface::class);
        $handler = $this->createMock(RequestHandlerInterface::class);
        
        $expectedResponse = $this->createMock(ResponseInterface::class);
        
        $handler->expects($this->once())
            ->method('handle')
            ->with($request)
            ->willReturn($expectedResponse);
        
        $result = $this->middleware->process($request, $handler);
        
        $this->assertSame($expectedResponse, $result);
    }

    public function testProcessWithHttpException(): void
    {
        $request = $this->createMock(ServerRequestInterface::class);
        $handler = $this->createMock(RequestHandlerInterface::class);
        
        $httpException = new HttpException($request, 'Not Found', 404);
        
        $handler->expects($this->once())
            ->method('handle')
            ->willThrowException($httpException);
        
        $this->responseFactory->expects($this->once())
            ->method('createResponse')
            ->willReturn($this->response);
            
        $this->response->expects($this->once())
            ->method('withStatus')
            ->with(404)
            ->willReturn($this->response);
            
        // Mock Twig's render method to return the response
        $this->twig->expects($this->once())
            ->method('render')
            ->with(
                $this->response,
                'default' . DIRECTORY_SEPARATOR . '404.twig',
                [
                    'basepath' => '',
                    'template' => 'default'
                ]
            )
            ->willReturn($this->response);
        
        $result = $this->middleware->process($request, $handler);
        
        $this->assertSame($this->response, $result);
    }

    public function testProcessWithDifferentStatusCode(): void
    {
        $request = $this->createMock(ServerRequestInterface::class);
        $handler = $this->createMock(RequestHandlerInterface::class);
        
        $httpException = new HttpException($request, 'Unauthorized', 401);
        
        $handler->expects($this->once())
            ->method('handle')
            ->willThrowException($httpException);
        
        $this->responseFactory->expects($this->once())
            ->method('createResponse')
            ->willReturn($this->response);
            
        $this->response->expects($this->once())
            ->method('withStatus')
            ->with(401)
            ->willReturn($this->response);
            
        // Mock Twig's render method to return the response
        $this->twig->expects($this->once())
            ->method('render')
            ->with(
                $this->response,
                'default' . DIRECTORY_SEPARATOR . '404.twig',
                [
                    'basepath' => '',
                    'template' => 'default'
                ]
            )
            ->willReturn($this->response);
        
        $result = $this->middleware->process($request, $handler);
        
        $this->assertSame($this->response, $result);
    }
}
