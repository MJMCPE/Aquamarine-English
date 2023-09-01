<?php

namespace pocketmine\level\generator\hell\structure;

use pocketmine\level\ChunkManager;
use pocketmine\utils\Random;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\ListTag;
use pocketmine\level\generator\hell\math\BoundingBox;

abstract class StructureStart {

    protected $level;
    protected $pieces = [];
    protected $boundingBox;
    private $chunkX;
    private $chunkZ;
    protected $random;

    public function __construct(ChunkManager $level, int $chunkX, int $chunkZ) {
        $this->level = $level;
        $this->chunkX = $chunkX;
        $this->chunkZ = $chunkZ;
        $this->random = new Random($level->getSeed());
        $this->random->setSeed($chunkX * $this->random->nextInt() ^ $chunkZ * $this->random->nextInt() ^ $level->getSeed());
        $this->boundingBox = BoundingBox::getUnknownBox();
    }

    public abstract function generatePieces(ChunkManager $level, int $chunkX, int $chunkZ);

    public function getBoundingBox(): BoundingBox {
        return $this->boundingBox;
    }

    public function getPieces(): array {
        return $this->pieces;
    }

    public function postProcess(ChunkManager $level, Random $random, BoundingBox $boundingBox, int $chunkX, int $chunkZ) {
        foreach ($this->pieces as $key => $piece) {
            if ($piece->getBoundingBox()->intersects($boundingBox) && !$piece->postProcess($level, $random, $boundingBox, $chunkX, $chunkZ)) {
                unset($this->pieces[$key]);
            }
        }
        $this->calculateBoundingBox();
    }

    protected function calculateBoundingBox() {
        $this->boundingBox = BoundingBox::getUnknownBox();
        foreach ($this->pieces as $piece) {
            $this->boundingBox->expand($piece->getBoundingBox());
        }
    }

    public final function createTag(): CompoundTag {
        $tag = new CompoundTag();
        $tag->putString("id", $this->getType());
        $tag->putInt("ChunkX", $this->chunkX);
        $tag->putInt("ChunkZ", $this->chunkZ);
        $tag->setTag("BB", $this->boundingBox->createTag());

        $children = new ListTag("Children");
        foreach ($this->pieces as $piece) {
            $children->add($piece->createTag());
        }
        $tag->setTag($children);

        return $tag;
    }

    protected function moveBelowSeaLevel(int $max, Random $random, int $min) {
        $range = $max - $min;
        $y = $this->boundingBox->getYSpan() + 1;
        if ($y < $range) {
            $y += $random->nextBoundedInt($range - $y);
        }

        $offset = $y - $this->boundingBox->y1;
        $this->boundingBox->move(0, $offset, 0);

        foreach ($this->pieces as $piece) {
            $piece->move(0, $offset, 0);
        }
    }

    protected function moveInsideHeights(Random $random, int $min, int $max) {
        $range = $max - $min + 1 - $this->boundingBox->getYSpan();
        if ($range > 1) {
            $y = $min + $random->nextBoundedInt($range);
        } else {
            $y = $min;
        }

        $offset = $y - $this->boundingBox->y0;
        $this->boundingBox->move(0, $offset, 0);

        foreach ($this->pieces as $piece) {
            $piece->move(0, $offset, 0);
        }
    }

    public function isValid(): bool {
        return !empty($this->pieces);
    }

    public function getChunkX(): int {
        return $this->chunkX;
    }

    public function getChunkZ(): int {
        return $this->chunkZ;
    }

    public abstract function getType(): string;
}
