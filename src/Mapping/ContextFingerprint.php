<?php

declare(strict_types=1);

/*
 * This file is part of the xAPI package.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace XApi\Repository\Doctrine\Mapping;

/**
 * Identifies the content of a {@link Context}: two contexts can only share the same row when they have the
 * same fingerprint and registration.
 *
 * The order of the activities, of the languages and of the keys of the extensions doesn't matter.
 *
 * @author Mathieu Boldo <mathieu.boldo@entrili.com>
 */
final readonly class ContextFingerprint
{
    private const string ALGORITHM = 'sha256';

    public static function create(Context $context): string
    {
        return hash(self::ALGORITHM, serialize([
            $context->revision,
            $context->platform,
            $context->language,
            $context->statement,
            self::describeObject($context->instructor),
            self::describeObject($context->team),
            $context->hasContextActivities,
            self::describeObjects($context->parentActivities ?? []),
            self::describeObjects($context->groupingActivities ?? []),
            self::describeObjects($context->categoryActivities ?? []),
            self::describeObjects($context->otherActivities ?? []),
            self::describeExtensions($context->extensions),
        ]));
    }

    private static function describeExtensions(?Extensions $extensions): ?array
    {
        return $extensions instanceof Extensions ? self::sortKeys($extensions->extensions) : null;
    }

    private static function describeObject(?StatementObject $statementObject): ?array
    {
        if (!$statementObject instanceof StatementObject) {
            return null;
        }

        return [
            $statementObject->type,
            $statementObject->activityId,
            $statementObject->hasActivityDefinition,
            self::sortKeys($statementObject->activityName),
            self::sortKeys($statementObject->activityDescription),
            $statementObject->activityType,
            $statementObject->activityMoreInfo,
            self::describeExtensions($statementObject->activityExtensions),
            $statementObject->mbox,
            $statementObject->mboxSha1Sum,
            $statementObject->openId,
            $statementObject->accountName,
            $statementObject->accountHomePage,
            $statementObject->name,
            self::describeObjects($statementObject->members ?? []),
        ];
    }

    /**
     * @param iterable<StatementObject> $statementObjects
     *
     * @return string[]
     */
    private static function describeObjects(iterable $statementObjects): array
    {
        $descriptions = [];

        foreach ($statementObjects as $statementObject) {
            $descriptions[] = serialize(self::describeObject($statementObject));
        }

        sort($descriptions, SORT_STRING);

        return $descriptions;
    }

    private static function sortKeys(mixed $value): mixed
    {
        if (!is_array($value)) {
            return $value;
        }

        if (!array_is_list($value)) {
            ksort($value, SORT_STRING);
        }

        return array_map(self::sortKeys(...), $value);
    }
}
