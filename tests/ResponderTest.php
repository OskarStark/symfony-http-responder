<?php

declare(strict_types=1);

/**
 * This file is part of oskarstark/symfony-http-responder.
 *
 * (c) Saif Eddin Gmati <azjezz@protonmail.com>
 * (c) Oskar Stark <oskarstark@googlemail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace OskarStark\Symfony\Http\Tests;

use OskarStark\Symfony\Http\Responder;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Serializer\SerializerInterface;
use Twig\Environment;

final class ResponderTest extends TestCase
{
    #[Test]
    public function empty(): void
    {
        $response = $this->createResponder()->empty();

        self::assertSame(Response::HTTP_NO_CONTENT, $response->getStatusCode());
    }

    #[Test]
    public function emptyStatus(): void
    {
        $response = $this->createResponder()->empty(Response::HTTP_INTERNAL_SERVER_ERROR, [
            'X-Error-Identifier' => 'XYZ',
        ]);

        self::assertSame(Response::HTTP_INTERNAL_SERVER_ERROR, $response->getStatusCode());
        self::assertSame('XYZ', $response->headers->get('X-Error-Identifier'));
    }

    #[Test]
    public function render(): void
    {
        $twig = $this->createMock(Environment::class);
        $twig
            ->expects($this->once())
            ->method('render')
            ->with('error.html.twig', ['message' => 'Not Found!'])
            ->willReturn('Not Found!');

        $response = $this->createResponder(twig: $twig)
            ->render('error.html.twig', ['message' => 'Not Found!'], Response::HTTP_NOT_FOUND);

        self::assertSame('Not Found!', $response->getContent());
        self::assertSame(Response::HTTP_NOT_FOUND, $response->getStatusCode());
        self::assertSame('text/html; charset=UTF-8', $response->headers->get('Content-Type'));
    }

    #[Test]
    public function renderWithContentType(): void
    {
        $twig = $this->createMock(Environment::class);
        $twig
            ->expects($this->once())
            ->method('render')
            ->with('content.json.twig', [])
            ->willReturn('{}');

        $response = $this->createResponder(twig: $twig)
            ->render('content.json.twig', [], Response::HTTP_OK, [
                'Content-Type' => 'application/json',
            ]);

        self::assertSame('{}', $response->getContent());
        self::assertSame('application/json', $response->headers->get('Content-Type'));
        self::assertSame(Response::HTTP_OK, $response->getStatusCode());
    }

    #[Test]
    public function redirect(): void
    {
        $response = $this->createResponder()->redirect('/user/azjezz');

        self::assertSame('/user/azjezz', $response->headers->get('Location'));
        self::assertSame(Response::HTTP_FOUND, $response->getStatusCode());
    }

    #[Test]
    public function response(): void
    {
        $response = $this->createResponder()->response('some content', Response::HTTP_FORBIDDEN, [
            'Content-Type' => 'text/plain',
        ]);

        self::assertSame('some content', $response->getContent());
        self::assertSame(Response::HTTP_FORBIDDEN, $response->getStatusCode());
        self::assertSame('text/plain', $response->headers->get('Content-Type'));
    }

    #[Test]
    public function route(): void
    {
        $urlGenerator = $this->createMock(UrlGeneratorInterface::class);
        $urlGenerator
            ->expects($this->once())
            ->method('generate')
            ->with('user_profile', ['username' => 'azjezz'])
            ->willReturn('/user/azjezz');

        $response = $this->createResponder(urlGenerator: $urlGenerator)->route('user_profile', [
            'username' => 'azjezz',
        ]);

        self::assertSame('/user/azjezz', $response->headers->get('Location'));
        self::assertSame(Response::HTTP_FOUND, $response->getStatusCode());
    }

    #[Test]
    public function json(): void
    {
        $serializer = $this->createMock(SerializerInterface::class);
        $serializer
            ->expects($this->once())
            ->method('serialize')
            ->with(['title' => 'Hello, World!'], 'json', [
                'json_encode_options' => JsonResponse::DEFAULT_ENCODING_OPTIONS,
            ])
            ->willReturn('{"title": "Hello, World!"}');

        $response = $this->createResponder(serializer: $serializer)->json(['title' => 'Hello, World!']);

        self::assertSame('{"title": "Hello, World!"}', $response->getContent());
    }

    #[Test]
    public function fileDefaultName(): void
    {
        $response = $this->createResponder()->file(__FILE__);

        self::assertSame('attachment; filename=ResponderTest.php', $response->headers->get('Content-Disposition'));
    }

    #[Test]
    public function fileAttachment(): void
    {
        $response = $this->createResponder()->file(__FILE__, 'invoice.pdf');

        self::assertSame('attachment; filename=invoice.pdf', $response->headers->get('Content-Disposition'));
    }

    #[Test]
    public function fileInline(): void
    {
        $response = $this->createResponder()->file(__FILE__, 'invoice.pdf', ResponseHeaderBag::DISPOSITION_INLINE);

        self::assertSame('inline; filename=invoice.pdf', $response->headers->get('Content-Disposition'));
    }

    private function createResponder(
        ?Environment $twig = null,
        ?UrlGeneratorInterface $urlGenerator = null,
        ?SerializerInterface $serializer = null,
    ): Responder {
        return new Responder(
            $twig ?? self::createStub(Environment::class),
            $urlGenerator ?? self::createStub(UrlGeneratorInterface::class),
            $serializer ?? self::createStub(SerializerInterface::class),
        );
    }
}
