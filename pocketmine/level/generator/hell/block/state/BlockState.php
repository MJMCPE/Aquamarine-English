<?php

namespace pocketmine\level\generator\hell\block\state;

use pocketmine\block\Block;
use pocketmine\level\generator\hell\math\Rotation;

class BlockState {

  private int $id;
  private int $meta;

  public function __construct(int $id, int $meta = 0){
    $this->id = $id;
    $this->meta = $meta;
  }

  public function getId(): int{
    return $this->id;
  }

  public function getMeta(): int{
    return $this->meta;
  }

  public function getFullId(): int{
    return ($this->id << 4) | ($this->meta & 0xf);
  }

  public function getBlock(): Block{
    return Block::get($this->id, $this->meta);
  }

  public function rotate(Rotation $rot): BlockState{
    return match($rot){
      Rotation::CLOCKWISE_90 => new BlockState($this->id, Rotation::clockwise90($this->id, $this->meta)),
      Rotation::CLOCKWISE_180 => new BlockState($this->id, Rotation::clockwise180($this->id, $this->meta)),
      Rotation::COUNTERCLOCKWISE_90 => new BlockState($this->id, Rotation::counterclockwise90($this->id, $this->meta)),
      default => $this
    };
  }

  public function equals($blockState): bool{
    if($blockState instanceof BlockState){
      return $this->id === $blockState->id && $this->meta === $blockState->meta;
    }
    return false;
  }

  public function hashCode(): int{
    return $this->id << 6 | $this->meta;
  }

  public function toString(): string{
      return "BlockState(id=$this->id, meta=$this->meta)";
  }

  public static function fromFullId(int $fullId): BlockState{
    return new BlockState($fullId >> 4, $fullId & 0xf);
  }

  public static function fromHash(int $hash): BlockState{
      return new BlockState($hash >> 6, $hash & 0x3f);
  }
}
