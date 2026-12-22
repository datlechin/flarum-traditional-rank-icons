<?php

/*
 * This file is part of datlechin/flarum-traditional-rank-icons.
 *
 * Copyright (c) 2026 Ngo Quoc Dat.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Datlechin\TraditionalRankIcons\Tests\integration;

use Flarum\Testing\integration\RetrievesAuthorizedUsers;
use Flarum\Testing\integration\TestCase;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;

class SendsWhatTheBadgesShowTest extends TestCase
{
    use RetrievesAuthorizedUsers;

    protected function setUp(): void
    {
        parent::setUp();

        $this->extension('datlechin-traditional-rank-icons');

        $this->prepareDatabase([
            'users' => [$this->normalUser()],
        ]);
    }

    #[Test]
    public function the_forum_page_loads_the_badge_script_and_styles(): void
    {
        $response = $this->send($this->request('GET', '/'));

        $this->assertSame(200, $response->getStatusCode());

        $assets = $this->tmpDir().'/public/assets';

        $this->assertStringContainsString('RankBadge', (string) file_get_contents("$assets/forum.js"));
        $this->assertStringContainsString('.RankBadge', (string) file_get_contents("$assets/forum.css"));
    }

    #[Test]
    public function a_reply_comes_with_the_name_icon_and_color_of_its_authors_groups(): void
    {
        $group = $this->json($this->send($this->request('POST', '/api/groups', [
            'authenticatedAs' => 1,
            'json' => ['data' => ['type' => 'groups', 'attributes' => [
                'nameSingular' => 'Veteran',
                'namePlural' => 'Veterans',
                'color' => '#f5e663',
                'icon' => 'fas fa-star',
            ]]],
        ])))['data']['id'];

        $member = $this->send($this->request('PATCH', '/api/users/2', [
            'authenticatedAs' => 1,
            'json' => ['data' => ['type' => 'users', 'id' => '2', 'relationships' => [
                'groups' => ['data' => [['type' => 'groups', 'id' => $group]]],
            ]]],
        ]));

        $this->assertSame(200, $member->getStatusCode());

        $discussion = $this->json($this->send($this->request('POST', '/api/discussions', [
            'authenticatedAs' => 1,
            'json' => ['data' => ['type' => 'discussions', 'attributes' => ['title' => 'Ranks', 'content' => 'First post']]],
        ])))['data']['id'];

        $reply = $this->send($this->request('POST', '/api/posts', [
            'authenticatedAs' => 2,
            'json' => ['data' => ['type' => 'posts', 'attributes' => ['content' => 'A reply'], 'relationships' => [
                'discussion' => ['data' => ['type' => 'discussions', 'id' => $discussion]],
            ]]],
        ]));

        $this->assertSame(201, $reply->getStatusCode());

        $posts = $this->send($this->request('GET', '/api/posts', [
            'queryParams' => ['filter' => ['discussion' => $discussion]],
        ]));

        $this->assertSame(200, $posts->getStatusCode());
        $this->assertSame(
            ['nameSingular' => 'Veteran', 'color' => '#f5e663', 'icon' => 'fas fa-star'],
            $this->includedGroup($posts, $group),
        );
    }

    #[Test]
    public function a_profile_comes_with_the_users_groups(): void
    {
        $response = $this->send($this->request('GET', '/api/users/1', ['authenticatedAs' => 2]));

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame(
            ['nameSingular' => 'Admin', 'color' => '#B72A2A', 'icon' => 'fas fa-wrench'],
            $this->includedGroup($response, '1'),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function json(ResponseInterface $response): array
    {
        $body = json_decode((string) $response->getBody(), true);

        return is_array($body) ? $body : [];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function includedGroup(ResponseInterface $response, string $id): ?array
    {
        foreach ($this->json($response)['included'] ?? [] as $resource) {
            if ($resource['type'] === 'groups' && $resource['id'] === $id) {
                $attributes = $resource['attributes'];

                return ['nameSingular' => $attributes['nameSingular'], 'color' => $attributes['color'], 'icon' => $attributes['icon']];
            }
        }

        return null;
    }
}
