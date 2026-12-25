<?php

declare(strict_types=1);

namespace Lyrasoft\Luna\Tests\Services;

use Lyrasoft\Luna\Entity\Tag;
use Lyrasoft\Luna\Entity\TagMap;
use Lyrasoft\Luna\Services\TagService;
use PHPUnit\Framework\Attributes\Before;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Unicorn\Enum\BasicState;
use Windwalker\Core\Testing\Database\TestDatabaseFixtures;
use Windwalker\Core\Testing\Traits\DatabaseTestTrait;
use Windwalker\Database\Event\QueryStartEvent;

/**
 * Runs TagService tag creation and tag-map logic against the real MySQL test DB.
 */
class TagServiceTest extends TestCase
{
    use DatabaseTestTrait;

    protected static function prepareTablesBeforeClass(): void
    {
        TestDatabaseFixtures::resetAndMigrate();
    }

    #[Before]
    protected function clearTagTables(): void
    {
        static::truncateTables(
            self::$orm->getEntityMetadata(Tag::class)->getTableName(),
            self::$orm->getEntityMetadata(TagMap::class)->getTableName(),
        );
    }

    private function createService(): TagService
    {
        return new TagService(self::$orm);
    }

    private function createTag(string $title = 'Test'): Tag
    {
        $tag = new Tag();
        $tag->title = $title;
        $tag->state = 1;

        return self::$orm->mapper(Tag::class)->createOne($tag);
    }

    #[Test]
    public function createTagsIfNewKeepsExistingIdsAndCreatesNewTags(): void
    {
        $service = $this->createService();

        $result = $service->createTagsIfNew(['5', 'new#PHP', 'new#Go']);

        self::assertSame('5', $result[0]);
        self::assertSame('PHP', self::$orm->findOne(Tag::class, $result[1])->title);
        self::assertSame('Go', self::$orm->findOne(Tag::class, $result[2])->title);
        self::assertSame(BasicState::PUBLISHED, self::$orm->findOne(Tag::class, $result[1])->state);
    }

    #[Test]
    public function createTagsIfNewAppliesConfigureCallback(): void
    {
        $service = $this->createService();

        $result = $service->createTagsIfNew(
            ['new#Rust'],
            static function (Tag $tag): Tag {
                $tag->alias = 'rust-lang';

                return $tag;
            }
        );

        self::assertSame('rust-lang', self::$orm->findOne(Tag::class, $result[0])->alias);
    }

    #[Test]
    public function createTagsIfNewUsesCustomPrefix(): void
    {
        $service = $this->createService();
        $service->setNewTagPrefix('add#');

        $result = $service->createTagsIfNew(['new#Ignored', 'add#Custom']);

        self::assertSame('new#Ignored', $result[0]);
        self::assertNotSame('add#Custom', $result[1]);
        self::assertSame('Custom', self::$orm->findOne(Tag::class, $result[1])?->title);
        self::assertSame('add#', $service->getNewTagPrefix());
    }

    #[Test]
    public function flushTagMapsReplacesMapsOfTarget(): void
    {
        $service = $this->createService();
        $mapper = self::$orm->mapper(TagMap::class);
        $tag1 = $this->createTag('One');
        $tag2 = $this->createTag('Two');
        $tag3 = $this->createTag('Three');

        iterator_to_array($service->flushTagMaps('article', 10, [$tag1->id, $tag2->id]));
        iterator_to_array($service->flushTagMaps('article', 10, [$tag3->id]));

        self::assertNull($mapper->findOne(['type' => 'article', 'target_id' => 10, 'tag_id' => $tag1->id]));
        self::assertNotNull($mapper->findOne(['type' => 'article', 'target_id' => 10, 'tag_id' => $tag3->id]));
    }

    #[Test]
    public function clearMapsOfTargetAndTagRemoveOnlyMatchingMaps(): void
    {
        $service = $this->createService();
        $mapper = self::$orm->mapper(TagMap::class);
        $tag1 = $this->createTag('One');
        $tag2 = $this->createTag('Two');
        iterator_to_array($service->flushTagMaps('article', 10, [$tag1->id, $tag2->id]));
        iterator_to_array($service->flushTagMaps('article', 11, [$tag1->id]));

        $service->clearMapsOfTarget('article', 10);

        self::assertNull($mapper->findOne(['type' => 'article', 'target_id' => 10, 'tag_id' => $tag2->id]));
        self::assertNotNull($mapper->findOne(['type' => 'article', 'target_id' => 11, 'tag_id' => $tag1->id]));

        $service->clearMapsOfTag('article', $tag1->id);

        self::assertNull($mapper->findOne(['type' => 'article', 'target_id' => 11, 'tag_id' => $tag1->id]));
    }

    #[Test]
    public function flushTagMapsSkipsTagsThatDoNotExist(): void
    {
        $service = $this->createService();
        $tag = $this->createTag('Existing');

        iterator_to_array(
            $service->flushTagMaps('article', 30, [$tag->id, 999999])
        );

        $mapper = self::$orm->mapper(TagMap::class);
        self::assertNotNull($mapper->findOne(['type' => 'article', 'target_id' => 30, 'tag_id' => $tag->id]));
        self::assertNull($mapper->findOne(['type' => 'article', 'target_id' => 30, 'tag_id' => 999999]));
    }

    #[Test]
    public function flushTagMapsChecksIterableIdsInOneQueryAndClearsEmptyInput(): void
    {
        $service = $this->createService();
        $first = $this->createTag('First');
        $second = $this->createTag('Second');
        $ids = (static function () use ($first, $second): \Generator {
            yield 'same-key' => (string) $first->id;
            yield 'same-key' => 999999;
            yield 'same-key' => (string) $second->id;
        })();
        $tagReads = 0;
        $table = self::$orm->getEntityMetadata(Tag::class)->getTableName();
        $listener = static function (QueryStartEvent $event) use (&$tagReads, $table): void {
            if (preg_match('/^\s*SELECT\b/i', $event->sql) && str_contains($event->sql, $table)) {
                $tagReads++;
            }
        };
        $db = self::$orm->getDb();
        $db->on(QueryStartEvent::class, $listener);

        try {
            iterator_to_array($service->flushTagMaps('article', 30, $ids));
            self::assertSame(1, $tagReads);

            $mapper = self::$orm->mapper(TagMap::class);
            self::assertNotNull($mapper->findOne(['type' => 'article', 'target_id' => 30, 'tag_id' => $first->id]));
            self::assertNotNull($mapper->findOne(['type' => 'article', 'target_id' => 30, 'tag_id' => $second->id]));
            self::assertNull($mapper->findOne(['type' => 'article', 'target_id' => 30, 'tag_id' => 999999]));

            iterator_to_array($service->flushTagMaps('article', 30, []));
            self::assertSame(1, $tagReads);
        } finally {
            $db->getEventDispatcher()->remove($listener);
        }

        self::assertNull($mapper->findOne(['type' => 'article', 'target_id' => 30, 'tag_id' => $first->id]));
        self::assertNull($mapper->findOne(['type' => 'article', 'target_id' => 30, 'tag_id' => $second->id]));
    }

    #[Test]
    public function flushTagMapsFromInputCreatesNewTagsBeforeMapping(): void
    {
        $service = $this->createService();

        iterator_to_array($service->flushTagMapsFromInput('article', 20, ['new#Fresh']));

        $map = self::$orm->mapper(TagMap::class)->findOne(['type' => 'article', 'target_id' => 20]);

        self::assertSame('Fresh', self::$orm->findOne(Tag::class, $map->tagId)->title);
    }
}
