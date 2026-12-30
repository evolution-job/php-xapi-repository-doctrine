<?php

/*
 * This file is part of the xAPI package.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace XApi\Repository\Doctrine\Mapping;

use Xabbuh\XApi\Model\IRI;
use Xabbuh\XApi\Model\LanguageMap;
use Xabbuh\XApi\Model\Verb as VerbModel;

/**
 * A {@link Verb} mapped to a storage backend.
 *
 * @author Christian Flothmann <christian.flothmann@xabbuh.de>
 */
class Verb
{
    /** Form of an RFC 5646 language tag */
    private const string LANGUAGE_TAG = '/^[a-z]{1,8}(?:-[a-z0-9]{1,8})*$/iD';

    public string $id;

    public int $identifier;

    public ?array $display = null;

    public function getModel(): VerbModel
    {
        $display = null;

        if (null !== $this->display) {
            $display = LanguageMap::create($this->display);
        }

        return new VerbModel(IRI::fromString($this->id), $display);
    }

    public static function fromModel(VerbModel $verbModel): self
    {
        $verb = new self();
        $verb->id = $verbModel->getId()->getValue();

        if (($display = $verbModel->getDisplay()) instanceof LanguageMap) {
            // Shared by all the statements of the verb: nothing else than languages
            foreach ($display->languageTags() as $languageTag) {
                if (1 === preg_match(self::LANGUAGE_TAG, (string) $languageTag)) {
                    $verb->display[$languageTag] = $display[$languageTag];
                }
            }
        }

        return $verb;
    }
}
