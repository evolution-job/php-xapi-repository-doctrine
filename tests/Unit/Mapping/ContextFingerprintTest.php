<?php

declare(strict_types=1);

/*
 * This file is part of the xAPI package.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace XApi\Repository\Doctrine\Tests\Unit\Mapping;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SplObjectStorage;
use Xabbuh\XApi\Model\Activity;
use Xabbuh\XApi\Model\Agent;
use Xabbuh\XApi\Model\Context as ContextModel;
use Xabbuh\XApi\Model\ContextActivities;
use Xabbuh\XApi\Model\Definition;
use Xabbuh\XApi\Model\Extensions;
use Xabbuh\XApi\Model\Group;
use Xabbuh\XApi\Model\InverseFunctionalIdentifier;
use Xabbuh\XApi\Model\IRI;
use Xabbuh\XApi\Model\LanguageMap;
use Xabbuh\XApi\Model\StatementId;
use Xabbuh\XApi\Model\StatementReference;
use XApi\Repository\Doctrine\Mapping\Context;

/**
 * @author Mathieu Boldo <mathieu.boldo@entrili.com>
 */
final class ContextFingerprintTest extends TestCase
{
    public function testEachDetailOfTheContextChangesTheFingerprint(): void
    {
        $fingerprints = [];

        foreach (self::provideDifferentContexts() as $name => $context) {
            $fingerprints[$name] = Context::fromModel($context)->fingerprint;
            self::assertSame(64, strlen((string) $fingerprints[$name]));
        }

        self::assertSame($fingerprints, array_unique($fingerprints));
    }

    #[DataProvider('provideSameContexts')]
    public function testTheOrderDoesNotChangeTheFingerprint(ContextModel $first, ContextModel $second): void
    {
        self::assertSame(Context::fromModel($first)->fingerprint, Context::fromModel($second)->fingerprint);
    }

    /**
     * @return iterable<string, array{ContextModel, ContextModel}>
     */
    public static function provideSameContexts(): iterable
    {
        yield 'activities' => [
            self::withActivities(new ContextActivities([self::activity('a'), self::activity('b')])),
            self::withActivities(new ContextActivities([self::activity('b'), self::activity('a')])),
        ];
        yield 'languages' => [
            self::withActivities(new ContextActivities([self::activity('a', ['en' => 'Name', 'fr' => 'Nom'])])),
            self::withActivities(new ContextActivities([self::activity('a', ['fr' => 'Nom', 'en' => 'Name'])])),
        ];
        yield 'extensions' => [
            new ContextModel()->withExtensions(self::extensions(['a' => ['x' => 1, 'y' => [1, 2]], 'b' => 2])),
            new ContextModel()->withExtensions(self::extensions(['b' => 2, 'a' => ['y' => [1, 2], 'x' => 1]])),
        ];
    }

    private static function activity(string $id, ?array $name = null): Activity
    {
        return new Activity(
            IRI::fromString('https://example.org/'.$id),
            null === $name ? null : new Definition(LanguageMap::create($name))
        );
    }

    private static function agent(string $name): Agent
    {
        return new Agent(InverseFunctionalIdentifier::withMbox(IRI::fromString('mailto:'.$name.'@example.org')));
    }

    private static function extensions(array $values): Extensions
    {
        $extensions = new SplObjectStorage();

        foreach ($values as $key => $value) {
            $extensions->offsetSet(IRI::fromString('https://example.org/'.$key), $value);
        }

        return new Extensions($extensions);
    }

    /**
     * @return iterable<string, ContextModel>
     */
    private static function provideDifferentContexts(): iterable
    {
        $context = new ContextModel();

        yield 'empty' => $context;
        yield 'revision' => $context->withRevision('1');
        yield 'platform' => $context->withPlatform('1');
        yield 'language' => $context->withLanguage('en');
        yield 'statement' => $context->withStatement(new StatementReference(StatementId::fromString('39e24cc4-69af-4b01-a824-1fdc6ea8a3af')));
        yield 'instructor' => $context->withInstructor(self::agent('a'));
        yield 'other instructor' => $context->withInstructor(self::agent('b'));
        yield 'team' => $context->withTeam(new Group(null, 'team', [self::agent('a')]));
        yield 'other member' => $context->withTeam(new Group(null, 'team', [self::agent('b')]));
        yield 'parent' => self::withActivities(new ContextActivities([self::activity('a')]));
        yield 'other parent' => self::withActivities(new ContextActivities([self::activity('b')]));
        yield 'named parent' => self::withActivities(new ContextActivities([self::activity('a', ['en' => 'Name'])]));
        yield 'grouping' => self::withActivities(new ContextActivities(null, [self::activity('a')]));
        yield 'category' => self::withActivities(new ContextActivities(null, null, [self::activity('a')]));
        yield 'other' => self::withActivities(new ContextActivities(null, null, null, [self::activity('a')]));
        yield 'extensions' => $context->withExtensions(self::extensions(['a' => [1, 2]]));
        yield 'list in another order' => $context->withExtensions(self::extensions(['a' => [2, 1]]));
    }

    private static function withActivities(ContextActivities $contextActivities): ContextModel
    {
        return new ContextModel()->withContextActivities($contextActivities);
    }
}
