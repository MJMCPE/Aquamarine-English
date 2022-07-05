<?php

namespace pocketmine\level\generator\populator;

use pocketmine\block\Block;

class Plant {

    /** @var Block[] $blocks */
    public $blocks = [];

    /**
     * Plant constructor.
     * @param Block $baseBlock
     * @param Block|null $secondaryBlock
     */
    public function __construct(Block $baseBlock, Block $secondaryBlock = null) {
        $this->blocks = [$baseBlock];
        if($secondaryBlock !== null) {
            $this->blocks[] = $secondaryBlock;
        }
    }
}
