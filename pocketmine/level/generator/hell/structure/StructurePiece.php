<?php
/*
namespace pocketmine\level\generator\hell\structure;

use pocketmine\block\Block;
use pocketmine\level\ChunkManager;
use pocketmine\math\Vector3;
use pocketmine\utils\Random;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\level\generator\hell\block\BlockTypes;
use pocketmine\level\generator\hell\block\state\BlockState;
use pocketmine\level\generator\hell\block\state\WeirdoDirection;
use pocketmine\level\generator\hell\math\BoundingBox;
use pocketmine\level\generator\hell\math\Rotation;

class StructurePiece {

    protected $level;
    protected $boundingBox;
    private $orientation = null;
    private $rotation = 0;
    protected $genDepth;

    protected function __construct($genDepth) {
        $this->genDepth = $genDepth;
    }

    public function __construct(CompoundTag $tag) {
        //parent::__construct($tag->getInt("GD"));
        if ($tag->hasTag("BB")) {
            $this->boundingBox = new BoundingBox($tag->getIntArray("BB"));
        }
        $orientation = $tag->getInt("O");
        $this->setOrientation($orientation == -1 ? null : $orientation);
    }

    public final function createTag() {
        $tag = new CompoundTag();
        $tag->putString("id", $this->getType());
        $tag->setTag("BB", $this->boundingBox->createTag());
        $orientation = $this->getOrientation();
        $tag->putInt("O", $orientation == null ? -1 : $orientation->getHorizontalIndex());
        $tag->putInt("GD", $this->genDepth);
        $this->addAdditionalSaveData($tag);
        return $tag;
    }

    protected abstract function addAdditionalSaveData(CompoundTag $tag);

    public function addChildren(StructurePiece $piece, array &$pieces, Random $random) {
        //NOOP
    }

    public abstract function postProcess(ChunkManager $level, Random $random, BoundingBox $boundingBox, int $chunkX, int $chunkZ);

    public function getBoundingBox() {
        return $this->boundingBox;
    }

    public function getGenDepth() {
        return $this->genDepth;
    }

    public static function findCollisionPiece(array $pieces, BoundingBox $boundingBox) {
        $iterator = new ArrayIterator($pieces);

        do {
            if (!$iterator->valid()) {
                return null;
            }

            $piece = $iterator->current();
            $iterator->next();
        } while ($piece->getBoundingBox() == null || !$piece->getBoundingBox()->intersects($boundingBox));

        return $piece;
    }

    protected function edgesLiquid(ChunkManager $level, BoundingBox $boundingBox) {
        $x0 = max($this->boundingBox->x0 - 1, $boundingBox->x0);
        $y0 = max($this->boundingBox->y0 - 1, $boundingBox->y0);
        $z0 = max($this->boundingBox->z0 - 1, $boundingBox->z0);
        $x1 = min($this->boundingBox->x1 + 1, $boundingBox->x1);
        $y1 = min($this->boundingBox->y1 + 1, $boundingBox->y1);
        $z1 = min($this->boundingBox->z1 + 1, $boundingBox->z1);

        for ($x = $x0; $x <= $x1; ++$x) {
            for ($z = $z0; $z <= $z1; ++$z) {
                if (BlockTypes::isLiquid($level->getBlockIdAt($x, $y0, $z)) || BlockTypes::isLiquid($level->getBlockIdAt($x, $y1, $z))) {
                    return true;
                }
            }
        }
        for ($x = $x0; $x <= $x1; ++$x) {
            for ($y = $y0; $y <= $y1; ++$y) {
                if (BlockTypes::isLiquid($level->getBlockIdAt($x, $y, $z0)) || BlockTypes::isLiquid($level->getBlockIdAt($x, $y, $z1))) {
                    return true;
                }
            }
        }
        for ($z = $z0; $z <= $z1; ++$z) {
            for ($y = $y0; $y <= $y1; ++$y) {
                if (BlockTypes::isLiquid($level->getBlockIdAt($x0, $y, $z)) || BlockTypes::isLiquid($level->getBlockIdAt($x1, $y, $z))) {
                    return true;
                }
            }
        }

        return false;
    }

    protected function getWorldX(int $x, int $z): int {
      $orientation = $this->getOrientation();
      if ($orientation === null) {
          return $x;
      } else {
          switch ($orientation) {
              case Vector3::SIDE_NORTH:
              case Vector3::SIDE_SOUTH:
                  return $this->boundingBox->minX + $x;
              case Vector3::SIDE_WEST:
                  return $this->boundingBox->maxX - $z;
              case Vector3::SIDE_EAST:
                  return $this->boundingBox->minX + $z;
              default:
                  return $x;
          }
      }
  }

  protected function getWorldY(int $y): int {
      return $this->getOrientation() === null ? $y : $y + $this->boundingBox->minY;
  }

  protected function getWorldZ(int $x, int $z): int {
      $orientation = $this->getOrientation();
      if ($orientation === null) {
          return $z;
      } else {
          switch ($orientation) {
              case Vector3::SIDE_NORTH:
                  return $this->boundingBox->maxZ - $z;
              case Vector3::SIDE_SOUTH:
                  return $this->boundingBox->minZ + $z;
              case Vector3::SIDE_WEST:
              case Vector3::SIDE_EAST:
                  return $this->boundingBox->minZ + $x;
              default:
                  return $z;
          }
      }
  }

  protected function placeBlock(ChunkManager $level, BlockState $block, int $x, int $y, int $z, BoundingBox $boundingBox): void {
      $vec = new Vector3($this->getWorldX($x, $z), $this->getWorldY($y), $this->getWorldZ($x, $z));
      if ($boundingBox->isVectorInXZ($vec)) {
          if ($this->rotation !== Rotation::NONE) {
              if ($block->getId() === BlockIds::NETHER_BRICK_STAIRS) {
                  if ($this->rotation === Rotation::CLOCKWISE_90) {
                      $block = $block->rotate($this->rotation);
                  } else if ($this->rotation === Rotation::CLOCKWISE_180) {
                      switch ($block->getMeta()) {
                          case WeirdoDirection::EAST:
                          case WeirdoDirection::WEST:
                              break;
                          case WeirdoDirection::SOUTH:
                          case WeirdoDirection::NORTH:
                              $block = $block->rotate($this->rotation);
                              break;
                      }
                  } else if ($this->rotation === Rotation::COUNTERCLOCKWISE_90) {
                      switch ($block->getMeta()) {
                          case WeirdoDirection::EAST:
                          case WeirdoDirection::WEST:
                              $block = $block->rotate(Rotation::CLOCKWISE_90);
                              break;
                          case WeirdoDirection::SOUTH:
                          case WeirdoDirection::NORTH:
                              $block = $block->rotate($this->rotation);
                              break;
                      }
                  }
              } else {
                  $block = $block->rotate($this->rotation);
              }
          }

          $level->setBlockIdAt($vec->x, $vec->y, $vec->z, $block->getId());
          $level->setBlockDataAt($vec->x, $vec->y, $vec->z, $block->getMeta());
      }
  }

  protected function getBlock(ChunkManager $level, int $x, int $y, int $z, BoundingBox $boundingBox): BlockState {
      $vec = new Vector3($this->getWorldX($x, $z), $this->getWorldY($y), $this->getWorldZ($x, $z));
      return $boundingBox->isVectorInXZ($vec) ? new BlockState($level->getBlockIdAt($vec->x, $vec->y, $vec->z), $level->getBlockDataAt($vec->x, $vec->y, $vec->z)) : BlockIds::AIR;
  }

  protected function isInterior(ChunkManager $level, int $x, int $y, int $z, BoundingBox $boundingBox): bool {
    $worldX = $this->getWorldX($x, $z);
    $worldY = $this->getWorldY($y + 1);
    $worldZ = $this->getWorldZ($x, $z);
    if (!$boundingBox->isInside(new Vector3($worldX, $worldY, $worldZ))) {
        return false;
    } else {
        $chunk = $level->getChunk($worldX >> 4, $worldZ >> 4);
        if ($chunk === null) {
            return false;
        }
        return $worldY < $chunk->getHighestBlockAt($worldX & 0xf, $worldZ & 0xf);
    }
  }

  protected function generateAirBox(ChunkManager $level, BoundingBox $boundingBox, int $x1, int $y1, int $z1, int $x2, int $y2, int $z2): void {
    for ($y = $y1; $y <= $y2; ++$y) {
        for ($x = $x1; $x <= $x2; ++$x) {
            for ($z = $z1; $z <= $z2; ++$z) {
                $this->placeBlock($level, BlockState::get(Block::AIR), $x, $y, $z, $boundingBox);
            }
        }
    }
  }

  protected function generateBox(ChunkManager $level, BoundingBox $boundingBox, int $x1, int $y1, int $z1, int $x2, int $y2, int $z2, BlockState $outsideBlock, BlockState $insideBlock, bool $skipAir): void {
    for ($y = $y1; $y <= $y2; ++$y) {
        for ($x = $x1; $x <= $x2; ++$x) {
            for ($z = $z1; $z <= $z2; ++$z) {
                if (!$skipAir || !$this->getBlock($level, $x, $y, $z, $boundingBox)->equals(BlockState::get(Block::AIR))) {
                    if ($y != $y1 && $y != $y2 && $x != $x1 && $x != $x2 && $z != $z1 && $z != $z2) {
                        $this->placeBlock($level, $insideBlock, $x, $y, $z, $boundingBox);
                    } else {
                        $this->placeBlock($level, $outsideBlock, $x, $y, $z, $boundingBox);
                    }
                }
            }
        }
    }
  }

  protected function generateBox1(ChunkManager $level, BoundingBox $boundingBox, int $x1, int $y1, int $z1, int $x2, int $y2, int $z2, bool $skipAir, Random $random, StructurePiece\BlockSelector $selector): void {
    for ($y = $y1; $y <= $y2; ++$y) {
        for ($x = $x1; $x <= $x2; ++$x) {
            for ($z = $z1; $z <= $z2; ++$z) {
                if (!$skipAir || !$this->getBlock($level, $x, $y, $z, $boundingBox)->equals(BlockState::get(Block::AIR))) {
                    $selector->next($random, $x, $y, $z, $y == $y1 || $y == $y2 || $x == $x1 || $x == $x2 || $z == $z1 || $z == $z2);
                    $this->placeBlock($level, $selector->getNext(), $x, $y, $z, $boundingBox);
                }
            }
        }
    }
  }

  protected function generateMaybeBox(ChunkManager $level, BoundingBox $boundingBox, Random $random, int $probability, int $x1, int $y1, int $z1, int $x2, int $y2, int $z2, BlockState $outsideBlock, BlockState $insideBlock, bool $skipAir, bool $checkInterior): void {
    for ($y = $y1; $y <= $y2; ++$y) {
        for ($x = $x1; $x <= $x2; ++$x) {
            for ($z = $z1; $z <= $z2; ++$z) {
                if ($random->nextBoundedInt(100) <= $probability && (!$skipAir || !$this->getBlock($level, $x, $y, $z, $boundingBox)->equals(BlockState::get(Block::AIR))) && (!$checkInterior || $this->isInterior($level, $x, $y, $z, $boundingBox))) {
                    if ($y != $y1 && $y != $y2 && $x != $x1 && $x != $x2 && $z != $z1 && $z != $z2) {
                        $this->placeBlock($level, $insideBlock, $x, $y, $z, $boundingBox);
                    } else {
                        $this->placeBlock($level, $outsideBlock, $x, $y, $z, $boundingBox);
                    }
                }
            }
        }
    }
  }

  protected function maybeGenerateBlock($level, $boundingBox, $random, $probability, $x, $y, $z, $block) {
    if ($random->nextBoundedInt(100) < $probability) {
        $this->placeBlock($level, $block, $x, $y, $z, $boundingBox);
    }
  }

  protected function generateUpperHalfSphere($level, $boundingBox, $x1, $y1, $z1, $x2, $y2, $z2, $block, $skipAir) {
    $xLen = $x2 - $x1 + 1;
    $yLen = $y2 - $y1 + 1;
    $zLen = $z2 - $z1 + 1;
    $xHalf = $x1 + $xLen / 2;
    $zHalf = $z1 + $zLen / 2;

    for ($y = $y1; $y <= $y2; ++$y) {
        $dy = ($y - $y1) / $yLen;
        for ($x = $x1; $x <= $x2; ++$x) {
            $dx = ($x - $xHalf) / ($xLen * .5);
            for ($z = $z1; $z <= $z2; ++$z) {
                $dz = ($z - $zHalf) / ($zLen * .5);
                if (!$skipAir || !$this->getBlock($level, $x, $y, $z, $boundingBox)->equals(BlockState::AIR())) {
                    $d = $dx * $dx + $dy * $dy + $dz * $dz;
                    if ($d <= 1.05) {
                        $this->placeBlock($level, $block, $x, $y, $z, $boundingBox);
                    }
                }
            }
        }
    }
  }

  protected function fillColumnDown($level, $block, $x, $y, $z, $boundingBox) {
    $worldX = $this->getWorldX($x, $z);
    $worldY = $this->getWorldY($y);
    $worldZ = $this->getWorldZ($x, $z);
    if ($boundingBox->isInside(new Vector3($worldX, $worldY, $worldZ))) {
        $chunk = $level->getChunk($worldX >> 4, $worldZ >> 4);
        $cx = $worldX & 0xf;
        $cz = $worldZ & 0xf;
        $blockId = $chunk->getBlockId($cx, $worldY, $cz);
        while (($blockId == Block::AIR || $blockId == Block::WATER || $blockId == Block::STILL_WATER || $blockId == Block::LAVA || $blockId == Block::STILL_LAVA) && $worldY > 1) {
            $chunk->setBlock($cx, $worldY, $cz, $block->getId(), $block->getMeta());
            $blockId = $chunk->getBlockId($cx, --$worldY, $cz);
        }
    }
  }

  public function move($x, $y, $z) {
    $this->boundingBox->move($x, $y, $z);
  }

  public function getOrientation() {
    return $this->orientation;
  }

  public function setOrientation($orientation) {
    $this->orientation = $orientation;
    if ($orientation == null) {
        $this->rotation = Rotation::NONE;
    } else {
        switch ($orientation) {
            case Vector3::SIDE_SOUTH:
                $this->rotation = Rotation::CLOCKWISE_180;
                break;
            case Vector3::SIDE_WEST:
                $this->rotation = Rotation::COUNTERCLOCKWISE_90;
                break;
            case Vector3::SIDE_EAST:
                $this->rotation = Rotation::CLOCKWISE_90;
                break;
            case Vector3::SIDE_NORTH:
            default:
                $this->rotation = Rotation::NONE;
        }
    }
  }


    public function getRotation(): Rotation{
        return $this->rotation;
    }

    public abstract function getType(): string;
}

abstract class BlockSelector {

    protected Block $next;

    protected BlockSelector() {
        $this->next = Block::AIR;
    }

    public abstract function next(Random $random, int $x, int $y, int $z, bool $hasNext);

    public function getNext(): Block{
        return $this->next;
    }
}
