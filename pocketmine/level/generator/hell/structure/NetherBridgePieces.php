<?php
/*
namespace pocketmine\level\generator\hell\structure;

use pocketmine\Server;
use pocketmine\block\Block;
use pocketmine\entity\hostile\Blaze;
use pocketmine\level\ChunkManager;
use pocketmine\utils\Random;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\ListTag;
use pocketmine\level\generator\hell\block\LiquidUpdater;
use pocketmine\level\generator\hell\block\state\Block;
use pocketmine\level\generator\hell\block\state\WeirdoDirection;
use pocketmine\level\generator\hell\loot\NetherBridgeChest;
use pocketmine\level\generator\hell\math\BoundingBox;
use pocketmine\level\generator\hell\scheduler\BlockActorSpawnTask;

class NetherBridgePieces {

  private const NETHER_BRICKS = Block::get(Block::NETHER_BRICKS);
  private const NETHER_BRICK_FENCE = Block::get(Block::NETHER_BRICK_FENCE);
  private const SOUL_SAND = Block::get(Block::SOUL_SAND);
  private const NETHER_WART = Block::get(Block::NETHER_WART_BLOCK);
  private const LAVA = Block::get(Block::LAVA);
  private const SPAWNER = Block::get(Block::MONSTER_SPAWNER);

  private const BRIDGE_PIECE_WEIGHTS = [
    new PieceWeight(BridgeStraight::class, 30, 0, true),
    new PieceWeight(BridgeCrossing::class, 10, 4),
    new PieceWeight(RoomCrossing::class, 10, 4),
    new PieceWeight(StairsRoom::class, 10, 3),
    new PieceWeight(MonsterThrone::class, 5, 2),
    new PieceWeight(CastleEntrance::class, 5, 1)
  ];

  private const CASTLE_PIECE_WEIGHTS = [
    new PieceWeight(CastleSmallCorridorPiece::class, 25, 0, true),
    new PieceWeight(CastleSmallCorridorCrossingPiece::class, 15, 5),
    new PieceWeight(CastleSmallCorridorRightTurnPiece::class, 5, 10),
    new PieceWeight(CastleSmallCorridorLeftTurnPiece::class, 5, 10),
    new PieceWeight(CastleCorridorStairsPiece::class, 10, 3, true),
    new PieceWeight(CastleCorridorTBalconyPiece::class, 7, 2),
    new PieceWeight(CastleStalkRoom::class, 5, 2)
  ];

  public static function init() {
      //NOOP
  }

  public static function findAndCreateBridgePieceFactory(PieceWeight $weight, array $pieces, Random $random, int $x, int $y, int $z, int $orientation, int $genDepth): ?NetherBridgePiece {
    $pieceClass = $weight->pieceClass;
    if ($pieceClass instanceof BridgeStraight) {
      return BridgeStraight::createPiece($pieces, $random, $x, $y, $z, $orientation, $genDepth);
    } elseif ($pieceClass instanceof BridgeCrossing) {
      return BridgeCrossing::createPiece($pieces, $x, $y, $z, $orientation, $genDepth);
    } elseif ($pieceClass instanceof RoomCrossing) {
      return RoomCrossing::createPiece($pieces, $x, $y, $z, $orientation, $genDepth);
    } elseif ($pieceClass instanceof StairsRoom) {
      return StairsRoom::createPiece($pieces, $x, $y, $z, $genDepth, $orientation);
    } elseif ($pieceClass instanceof MonsterThrone) {
      return MonsterThrone::createPiece($pieces, $x, $y, $z, $genDepth, $orientation);
    } elseif ($pieceClass instanceof CastleEntrance) {
      return CastleEntrance::createPiece($pieces, $random, $x, $y, $z, $orientation, $genDepth);
    } elseif ($pieceClass instanceof CastleSmallCorridorPiececlass) {
      return CastleSmallCorridorPiece::createPiece($pieces, $x, $y, $z, $orientation, $genDepth);
    } elseif ($pieceClass instanceof CastleSmallCorridorRightTurnPiece) {
      return CastleSmallCorridorRightTurnPiece::createPiece($pieces, $random, $x, $y, $z, $orientation, $genDepth);
    } elseif ($pieceClass instanceof CastleSmallCorridorLeftTurnPiece) {
      return CastleSmallCorridorLeftTurnPiece::createPiece($pieces, $random, $x, $y, $z, $orientation, $genDepth);
    } elseif ($pieceClass instanceof CastleCorridorStairsPiece) {
      return CastleCorridorStairsPiece::createPiece($pieces, $x, $y, $z, $orientation, $genDepth);
    } elseif ($pieceClass instanceof CastleCorridorTBalconyPiece) {
      return CastleCorridorTBalconyPiece::createPiece($pieces, $x, $y, $z, $orientation, $genDepth);
    } elseif ($pieceClass instanceof CastleSmallCorridorCrossingPiece) {
      return CastleSmallCorridorCrossingPiece::createPiece($pieces, $x, $y, $z, $orientation, $genDepth);
    } elseif ($pieceClass instanceof CastleStalkRoom) {
      return CastleStalkRoom::createPiece($pieces, $x, $y, $z, $orientation, $genDepth);
    }
    return null;
  }
}

class PieceWeight{

  public $pieceClass;
  public $weight;
  public $placeCount;
  public $maxPlaceCount;
  public $allowInRow;

  public function __construct($pieceClass, $weight, $maxPlaceCount, $allowInRow = false) {
    $this->pieceClass = $pieceClass;
    $this->weight = $weight;
    $this->maxPlaceCount = $maxPlaceCount;
    $this->allowInRow = $allowInRow;
  }

  public function doPlace($genDepth) {
    return $this->maxPlaceCount == 0 || $this->placeCount < $this->maxPlaceCount;
  }

  public function isValid() {
    return $this->maxPlaceCount == 0 || $this->placeCount < $this->maxPlaceCount;
  }
}

class NetherBridgePiece extends StructurePiece {

  protected function addAdditionalSaveData(CompoundTag $tag) {
      //NOOP
  }

  private function updatePieceWeight($weights) {
    $success = false;
    $total = 0;

    foreach ($weights as $weight) {
      if ($weight->maxPlaceCount > 0 && $weight->placeCount < $weight->maxPlaceCount) {
          $success = true;
      }
      $total += $weight->weight;
    }

    return $success ? $total : -1;
  }

  private function generatePiece($start, $weights, $pieces, $random, $x, $y, $z, $orientation, $genDepth) {
    $total = $this->updatePieceWeight($weights);
    if ($total > 0 && $genDepth <= 30) {
      for ($i = 0; $i < 5; ++$i) {
        $target = $random->nextBoundedInt($total);

        foreach ($weights as $weight) {
          $target -= $weight->weight;

          if ($target < 0) {
            if (!$weight->doPlace($genDepth) || $weight == $start->previousPiece && !$weight->allowInRow) {
              break;
            }

            $piece = $this->findAndCreateBridgePieceFactory($weight, $pieces, $random, $x, $y, $z, $orientation, $genDepth);
            if ($piece != null) {
              ++$weight->placeCount;
              $start->previousPiece = $weight;

              if (!$weight->isValid()) {
                unset($weights[array_search($weight, $weights)]);
              }
              return $piece;
            }
          }
        }
      }
    }
    return BridgeEndFiller::createPiece($pieces, $random, $x, $y, $z, $orientation, $genDepth);
  }

  private function generateAndAddPiece($start, $pieces, $random, $x, $y, $z, $orientation, $genDepth, $isCastle) {
    if (abs($x - $start->getBoundingBox()->x0) > 112 || abs($z - $start->getBoundingBox()->z0) > 112) {
      return BridgeEndFiller::createPiece($pieces, $random, $x, $y, $z, $orientation, $genDepth);
    }

    if ($isCastle) {
      $availablePieces = $start->availableCastlePieces;
    } else {
      $availablePieces = $start->availableBridgePieces;
    }

    $piece = $this->generatePiece($start, $availablePieces, $pieces, $random, $x, $y, $z, $orientation, $genDepth + 1);
    if ($piece != null) {
      $pieces[] = $piece;
      $start->pendingChildren[] = $piece;
    }

    return $piece;
  }

  protected function generateChildForward(StartPiece $start, array $pieces, NukkitRandom $random, int $horizontalOffset, int $yOffset, bool $isCastle): ?StructurePiece {
    $orientation = $this->getOrientation();
    if ($orientation !== null) {
        switch ($orientation) {
            case Vector3::SIDE_NORTH:
            default:
                return $this->generateAndAddPiece($start, $pieces, $random, $this->boundingBox->x0 + $horizontalOffset, $this->boundingBox->y0 + $yOffset, $this->boundingBox->z0 - 1, $orientation, $this->getGenDepth(), $isCastle);
            case Vector3::SIDE_SOUTH:
                return $this->generateAndAddPiece($start, $pieces, $random, $this->boundingBox->x0 + $horizontalOffset, $this->boundingBox->y0 + $yOffset, $this->boundingBox->z1 + 1, $orientation, $this->getGenDepth(), $isCastle);
            case Vector3::SIDE_WEST:
                return $this->generateAndAddPiece($start, $pieces, $random, $this->boundingBox->x0 - 1, $this->boundingBox->y0 + $yOffset, $this->boundingBox->z0 + $horizontalOffset, $orientation, $this->getGenDepth(), $isCastle);
            case Vector3::SIDE_EAST:
                return $this->generateAndAddPiece($start, $pieces, $random, $this->boundingBox->x1 + 1, $this->boundingBox->y0 + $yOffset, $this->boundingBox->z0 + $horizontalOffset, $orientation, $this->getGenDepth(), $isCastle);
        }
    }
    return null;
  }

  protected function generateChildLeft(StartPiece $start, array $pieces, NukkitRandom $random, int $yOffset, int $horizontalOffset, bool $isCastle): ?StructurePiece {
      $orientation = $this->getOrientation();
      if ($orientation !== null) {
          switch ($orientation) {
              case Vector3::SIDE_NORTH:
              case Vector3::SIDE_SOUTH:
              default:
                  return $this->generateAndAddPiece($start, $pieces, $random, $this->boundingBox->x0 - 1, $this->boundingBox->y0 + $yOffset, $this->boundingBox->z0 + $horizontalOffset, Vector3::SIDE_WEST, $this->getGenDepth(), $isCastle);
              case Vector3::SIDE_WEST:
              case Vector3::SIDE_EAST:
                  return $this->generateAndAddPiece($start, $pieces, $random, $this->boundingBox->x0 + $horizontalOffset, $this->boundingBox->y0 + $yOffset, $this->boundingBox->z0 - 1, Vector3::SIDE_NORTH, $this->getGenDepth(), $isCastle);
          }
      }
      return null;
  }

  protected function generateChildRight(StartPiece $start, array $pieces, NukkitRandom $random, int $yOffset, int $horizontalOffset, bool $isCastle): ?StructurePiece {
      $orientation = $this->getOrientation();
      if ($orientation !== null) {
          switch ($orientation) {
              case Vector3::SIDE_NORTH:
              case Vector3::SIDE_SOUTH:
              default:
                  return $this->generateAndAddPiece($start, $pieces, $random, $this->boundingBox->x1 + 1, $this->boundingBox->y0 + $yOffset, $this->boundingBox->z0 + $horizontalOffset, Vector3::SIDE_EAST, $this->getGenDepth(), $isCastle);
              case Vector3::SIDE_WEST:
              case Vector3::SIDE_EAST:
                  return $this->generateAndAddPiece($start, $pieces, $random, $this->boundingBox->x0 + $horizontalOffset, $this->boundingBox->y0 + $yOffset, $this->boundingBox->z1 + 1, Vector3::SIDE_SOUTH, $this->getGenDepth(), $isCastle);
          }
      }
      return null;
  }

  protected static function isOkBox($boundingBox) {
    return $boundingBox !== null && $boundingBox->y0 > 10;
  }
}

class StartPiece extends BridgeCrossing {

  public $previousPiece;
  public $availableBridgePieces;
  public $availableCastlePieces;
  public $pendingChildren;

  public function __construct(Random $random, int $x, int $z, CompoundTag $tag) {
    parent::__construct(null, null, null, $random, $x, $z, $tag);
    $this->pendingChildren = [];

    $this->availableBridgePieces = [];
    foreach (NetherBridgePieces::BRIDGE_PIECE_WEIGHTS as $weight) {
      $weight->placeCount = 0;
      $this->availableBridgePieces[] = $weight;
    }

    $this->availableCastlePieces = [];
    foreach (NetherBridgePieces::CASTLE_PIECE_WEIGHTS as $weight) {
      $weight->placeCount = 0;
      $this->availableCastlePieces[] = $weight;
    }
  }

  public function getType(): string {
    return "NeStart";
  }
}

class BridgeStraight extends NetherBridgePiece {

  public function getType(): string {
    return "NeBS";
  }

  public function addChildren(StructurePiece $piece, array $pieces, Random $random): void {
    $this->generateChildForward($piece, $pieces, $random, 1, 3, false);
  }

  public static function createPiece(array $pieces, Random $random, int $x, int $y, int $z, int $orientation, int $genDepth): ?BridgeStraight {
    $boundingBox = BoundingBox::orientBox($x, $y, $z, -1, -3, 0, 5, 10, 19, $orientation);
    return NetherBridgePiece::isOkBox($boundingBox) && StructurePiece::findCollisionPiece($pieces, $boundingBox) === null ?
      new BridgeStraight($genDepth, $random, $boundingBox, $orientation) : null;
  }

  public function postProcess(ChunkManager $level, Random $random, BoundingBox $boundingBox, int $chunkX, int $chunkZ): bool {
    $this->generateBox($level, $boundingBox, 0, 3, 0, 4, 4, 18, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 1, 5, 0, 3, 7, 18, Block::get(Block::AIR), Block::get(Block::AIR), false);
    $this->generateBox($level, $boundingBox, 0, 5, 0, 0, 5, 18, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 4, 5, 0, 4, 5, 18, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 0, 2, 0, 4, 2, 5, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 0, 2, 13, 4, 2, 18, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 0, 0, 0, 4, 1, 3, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 0, 0, 15, 4, 1, 18, NETHER_BRICKS, NETHER_BRICKS, false);

    for ($x = 0; $x <= 4; ++$x) {
      for ($z = 0; $z <= 2; ++$z) {
        $this->fillColumnDown($level, NETHER_BRICKS, $x, -1, $z, $boundingBox);
        $this->fillColumnDown($level, NETHER_BRICKS, $x, -1, 18 - $z, $boundingBox);
      }
    }

    $this->generateBox($level, $boundingBox, 0, 1, 1, 0, 4, 1, NETHER_BRICK_FENCE, NETHER_BRICK_FENCE, false);
    $this->generateBox($level, $boundingBox, 0, 3, 4, 0, 4, 4, NETHER_BRICK_FENCE, NETHER_BRICK_FENCE, false);
    $this->generateBox($level, $boundingBox, 0, 3, 14, 0, 4, 14, NETHER_BRICK_FENCE, NETHER_BRICK_FENCE, false);
    $this->generateBox($level, $boundingBox, 0, 1, 17, 0, 4, 17, NETHER_BRICK_FENCE, NETHER_BRICK_FENCE, false);
    $this->generateBox($level, $boundingBox, 4, 1, 1, 4, 4, 1, NETHER_BRICK_FENCE, NETHER_BRICK_FENCE, false);
    $this->generateBox($level, $boundingBox, 4, 3, 4, 4, 4, 4, NETHER_BRICK_FENCE, NETHER_BRICK_FENCE, false);
    $this->generateBox($level, $boundingBox, 4, 3, 14, 4, 4, 14, NETHER_BRICK_FENCE, NETHER_BRICK_FENCE, false);
    $this->generateBox($level, $boundingBox, 4, 1, 17, 4, 4, 17, NETHER_BRICK_FENCE, NETHER_BRICK_FENCE, false);

    return true;
  }
}


class BridgeEndFiller extends NetherBridgePiece {

  private $selfSeed;

  public function __construct($genDepth, Random $random, BoundingBox $boundingBox, $orientation, CompoundTag $tag) {
    parent::__construct($genDepth, $tag);
    $this->setOrientation($orientation);
    $this->boundingBox = $boundingBox;
    $this->selfSeed = $random->nextInt();
    $this->selfSeed = $tag->getInt("Seed");
  }

  public function getType() {
    return "NeBEF";
  }

  public static function createPiece($pieces, Random $random, $x, $y, $z, $orientation, $genDepth) {
    $boundingBox = BoundingBox::orientBox($x, $y, $z, -1, -3, 0, 5, 10, 8, $orientation);
    return NetherBridgePiece::isOkBox($boundingBox) && StructurePiece::findCollisionPiece($pieces, $boundingBox) == null ?
      new BridgeEndFiller($genDepth, $random, $boundingBox, $orientation) : null;
  }

  protected function addAdditionalSaveData(CompoundTag $tag) {
    parent::addAdditionalSaveData($tag);
    $tag->putInt("Seed", $this->selfSeed);
  }

  public function postProcess(ChunkManager $level, Random $random, BoundingBox $boundingBox, $chunkX, $chunkZ) {
    $rand = new Random($this->selfSeed);

    for ($x = 0; $x <= 4; ++$x) {
      for ($y = 3; $y <= 4; ++$y) {
        $this->generateBox($level, $boundingBox, $x, $y, 0, $x, $y, $rand->nextBoundedInt(8), NETHER_BRICKS, NETHER_BRICKS, false);
      }
    }

    $this->generateBox($level, $boundingBox, 0, 5, 0, 0, 5, $rand->nextBoundedInt(8), NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 4, 5, 0, 4, 5, $rand->nextBoundedInt(8), NETHER_BRICKS, NETHER_BRICKS, false);

    for ($x = 0; $x <= 4; ++$x) {
      $this->generateBox($level, $boundingBox, $x, 2, 0, $x, 2, $rand->nextBoundedInt(5), NETHER_BRICKS, NETHER_BRICKS, false);
    }

    for ($x = 0; $x <= 4; ++$x) {
      for ($y = 0; $y <= 1; ++$y) {
        $this->generateBox($level, $boundingBox, $x, $y, 0, $x, $y, $rand->nextBoundedInt(3), NETHER_BRICKS, NETHER_BRICKS, false);
      }
    }

    return true;
  }
}

class BridgeCrossing extends NetherBridgePiece {

  public function __construct(?int $genDepth, ?BoundingBox $boundingBox, ?int $orientation, ?Random $random = null, $x = 0, $z = 0, ?CompoundTag $tag = null) {
    if($genDepth !== null and $boundingBox !== null and $orientation !== null){
      parent::__construct($genDepth);
      $this->setOrientation($orientation);
      $this->boundingBox = $boundingBox;
    }else{
      parent::__construct(0);
      $this->setOrientation(mt_rand(2, 5));
      $this->boundingBox = new BoundingBox($x, 64, $z, $x + 19 - 1, 73, $z + 19 - 1);
    }
    if($tag !== null){
      parent::__construct($tag);
    }
  }

  public function getType(){
    return "NeBCr";
  }

  public function addChildren(StructurePiece $piece, array $pieces, Random $random) {
    $this->generateChildForward($piece, $pieces, $random, 8, 3, false);
    $this->generateChildLeft($piece, $pieces, $random, 3, 8, false);
    $this->generateChildRight($piece, $pieces, $random, 3, 8, false);
  }

  public static function createPiece(array $pieces, int $x, int $y, int $z, int $orientation, int $genDepth) {
    $boundingBox = BoundingBox::orientBox($x, $y, $z, -8, -3, 0, 19, 10, 19, $orientation);
    return NetherBridgePiece::isOkBox($boundingBox) and StructurePiece::findCollisionPiece($pieces, $boundingBox) == null ? new BridgeCrossing($genDepth, $boundingBox, $orientation) : null;
  }

  public function postProcess(ChunkManager $level, Random $random, BoundingBox $boundingBox, int $chunkX, int $chunkZ) {
    $this->generateBox($level, $boundingBox, 7, 3, 0, 11, 4, 18, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 0, 3, 7, 18, 4, 11, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 8, 5, 0, 10, 7, 18, Block::get(Block::AIR), Block::get(Block::AIR), false);
    $this->generateBox($level, $boundingBox, 0, 5, 8, 18, 7, 10, Block::get(Block::AIR), Block::get(Block::AIR), false);
    $this->generateBox($level, $boundingBox, 7, 5, 0, 7, 5, 7, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 7, 5, 11, 7, 5, 18, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 11, 5, 0, 11, 5, 7, NETHER_BRICKS, NETHERBRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 11, 5, 11, 11, 5, 18, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 0, 5, 7, 7, 5, 7, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 11, 5, 7, 18, 5, 7, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 0, 5, 11, 7, 5, 11, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 11, 5, 11, 18, 5, 11, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 7, 2, 0, 11, 2, 5, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 7, 2, 13, 11, 2, 18, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 7, 0, 0, 11, 1, 3, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 7, 0, 15, 11, 1, 18, NETHER_BRICKS, NETHER_BRICKS, false);

    for ($x = 7; $x <= 11; ++$x){
      for ($z = 0; $z <= 2; ++$z){
        $this->fillColumnDown($level, NETHER_BRICKS, $x, -1, $z, $boundingBox);
        $this->fillColumnDown($level, NETHER_BRICKS, $x, -1, 18 - $z, $boundingBox);
      }
    }

    $this->generateBox($level, $boundingBox, 0, 2, 7, 5, 2, 11, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 13, 2, 7, 18, 2, 11, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 0, 0, 7, 3, 1, 11, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 15, 0, 7, 18, 1, 11, NETHER_BRICKS, NETHER_BRICKS, false);

    for($x = 0; $x <= 2; ++$x){
      for($z = 7; $z <= 11; ++$z){
        $this->fillColumnDown($level, NETHER_BRICKS, $x, -1, $z, $boundingBox);
        $this->fillColumnDown($level, NETHER_BRICKS, 18 - $x, -1, $z, $boundingBox);
      }
    }
    return true;
  }
}

class RoomCrossing extends NetherBridgePiece {

  public function __construct(int $genDepth, BoundingBox $boundingBox, int $orientation, ?CompoundTag $tag = null) {
    parent::__construct($genDepth, $tag);
    $this->setOrientation($orientation);
    $this->boundingBox = $boundingBox;
  }

  public function getType(): string {
    return "NeRC";
  }

  public function addChildren(StructurePiece $piece, array &$pieces, Random $random): void {
    $this->generateChildForward($piece, $pieces, $random, 2, 0, false);
    $this->generateChildLeft($piece, $pieces, $random, 0, 2, false);
    $this->generateChildRight($piece, $pieces, $random, 0, 2, false);
  }

  public static function createPiece(array $pieces, int $x, int $y, int $z, int $orientation, int $genDepth): ?RoomCrossing {
    $boundingBox = BoundingBox::orientBox($x, $y, $z, -2, 0, 0, 7, 9, 7, $orientation);
    return NetherBridgePiece::isOkBox($boundingBox) && StructurePiece::findCollisionPiece($pieces, $boundingBox) === null ?
      new RoomCrossing($genDepth, $boundingBox, $orientation) : null;
  }

  public function postProcess($level, $random, $boundingBox, $chunkX, $chunkZ) {
    $this->generateBox($level, $boundingBox, 0, 0, 0, 6, 1, 6, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 0, 2, 0, 6, 7, 6, Block::get(Block::AIR), Block::get(Block::AIR), false);
    $this->generateBox($level, $boundingBox, 0, 2, 0, 1, 6, 0, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 0, 2, 6, 1, 6, 6, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 5, 2, 0, 6, 6, 0, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 5, 2, 6, 6, 6, 6, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 0, 2, 0, 0, 6, 1, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 0, 2, 5, 0, 6, 6, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 6, 2, 0, 6, 6, 1, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 6, 2, 5, 6, 6, 6, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 2, 6, 0, 4, 6, 0, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 2, 5, 0, 4, 5, 0, NETHER_BRICK_FENCE, NETHER_BRICK_FENCE, false);
    $this->generateBox($level, $boundingBox, 2, 6, 6, 4, 6, 6, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 2, 5, 6, 4, 5, 6, NETHER_BRICK_FENCE, NETHER_BRICK_FENCE, false);
    $this->generateBox($level, $boundingBox, 0, 6, 2, 0, 6, 4, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 0, 5, 2, 0, 5, 4, NETHER_BRICK_FENCE, NETHER_BRICK_FENCE, false);
    $this->generateBox($level, $boundingBox, 6, 6, 2, 6, 6, 4, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 6, 5, 2, 6, 5, 4, NETHER_BRICK_FENCE, NETHER_BRICK_FENCE, false);

    for ($x = 0; $x <= 6; ++$x) {
      for ($z = 0; $z <= 6; ++$z) {
        $this->fillColumnDown($level, NETHER_BRICKS, $x, -1, $z, $boundingBox);
      }
    }

    return true;
  }
}

class StairsRoom extends NetherBridgePiece {

  public function __construct($genDepth, $boundingBox, $orientation, ?CompoundTag $tag = null) {
    parent::__construct($genDepth, $tag);
    $this->setOrientation($orientation);
    $this->boundingBox = $boundingBox;
  }

  public function getType() {
    return "NeSR";
  }

  public function addChildren(StructurePiece $piece, &$pieces, $random) {
    $this->generateChildRight($piece, $pieces, $random, 6, 2, false);
  }

  public static function createPiece(&$pieces, $x, $y, $z, $genDepth, $orientation) {
    $boundingBox = BoundingBox::orientBox($x, $y, $z, -2, 0, 0, 7, 11, 7, $orientation);
    if (NetherBridgePiece::isOkBox($boundingBox) && StructurePiece::findCollisionPiece($pieces, $boundingBox) == null) {
      return new StairsRoom($genDepth, $boundingBox, $orientation);
    } else {
      return null;
    }
  }

  public function postProcess($level, $random, $boundingBox, $chunkX, $chunkZ) {
    $this->generateBox($level, $boundingBox, 0, 0, 0, 6, 1, 6, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 0, 2, 0, 6, 10, 6, Block::get(Block::AIR), Block::get(Block::AIR), false);
    $this->generateBox($level, $boundingBox, 0, 2, 0, 1, 8, 0, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 5, 2, 0, 6, 8, 0, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 0, 2, 1, 0, 8, 6, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 6, 2, 1, 6, 8, 6, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 1, 2, 6, 5, 8, 6, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 0, 3, 2, 0, 5, 4, NETHER_BRICK_FENCE, NETHER_BRICK_FENCE, false);
    $this->generateBox($level, $boundingBox, 6, 3, 2, 6, 5, 2, NETHER_BRICK_FENCE, NETHER_BRICK_FENCE, false);
    $this->generateBox($level, $boundingBox, 6, 3, 4, 6, 5, 4, NETHER_BRICK_FENCE, NETHER_BRICK_FENCE, false);
    $this->placeBlock($level, NETHER_BRICKS, 5, 2, 5, $boundingBox);
    $this->generateBox($level, $boundingBox, 4, 2, 5, 4, 3, 5, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 3, 2, 5, 3, 4, 5, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 2, 2, 5, 2, 5, 5, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 1, 2, 5, 1, 6, 5, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 1, 7, 1, 5, 7, 4, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 6, 8, 2, 6, 8, 4, Block::get(Block::AIR), Block::get(Block::AIR), false);
    $this->generateBox($level, $boundingBox, 2, 6, 0, 4, 8, 0, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 2, 5, 0, 4, 5, 0, NETHER_BRICK_FENCE, NETHER_BRICK_FENCE, false);

    for ($x = 0; $x <= 6; ++$x) {
      for ($z = 0; $z <= 6; ++$z) {
        $this->fillColumnDown($level, NETHER_BRICKS, $x, -1, $z, $boundingBox);
      }
    }

    return true;
  }
}

class MonsterThrone extends NetherBridgePiece {
  private $hasPlacedSpawner;

  public function __construct($genDepth, $boundingBox, $orientation, ?CompoundTag $tag = null) {
    parent::__construct($genDepth, $tag);
    if($tag !== null){
      $this->hasPlacedSpawner = $tag->getBoolean("Mob");
    }
    $this->setOrientation($orientation);
    $this->boundingBox = $boundingBox;
  }

  public function getType(): string{
    return "NeMT";
  }

  protected function addAdditionalSaveData(CompoundTag $tag) {
    parent::addAdditionalSaveData($tag);
    $tag->putBoolean("Mob", $this->hasPlacedSpawner);
  }

  public static function createPiece($pieces, $x, $y, $z, $genDepth, $orientation) {
    $boundingBox = BoundingBox::orientBox($x, $y, $z, -2, 0, 0, 7, 8, 9, $orientation);
    return NetherBridgePiece::isOkBox($boundingBox) && StructurePiece::findCollisionPiece($pieces, $boundingBox) == null ?
      new MonsterThrone($genDepth, $boundingBox, $orientation) : null;
  }

  public function postProcess($level, $random, $boundingBox, $chunkX, $chunkZ) {
    $this->generateBox($level, $boundingBox, 0, 2, 0, 6, 7, 7, Block::get(Block::AIR), Block::get(Block::AIR), false);
    $this->generateBox($level, $boundingBox, 1, 0, 0, 5, 1, 7, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 1, 2, 1, 5, 2, 7, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 1, 3, 2, 5, 3, 7, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 1, 4, 3, 5, 4, 7, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 1, 2, 0, 1, 4, 2, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 5, 2, 0, 5, 4, 2, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 1, 5, 2, 1, 5, 3, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 5, 5, 2, 5, 5, 3, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 0, 5, 3, 0, 5, 8, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 6, 5, 3, 6, 5, 8, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 1, 5, 8, 5, 5, 8, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->placeBlock($level, NETHER_BRICK_FENCE, 1, 6, 3, $boundingBox);
    $this->placeBlock($level, NETHER_BRICK_FENCE, 5, 6, 3, $boundingBox);
    $this->placeBlock($level, NETHER_BRICK_FENCE, 0, 6, 3, $boundingBox);
    $this->placeBlock($level, NETHER_BRICK_FENCE, 6, 6, 3, $boundingBox);
    $this->generateBox($level, $boundingBox, 0, 6, 4, 0, 6, 7, NETHER_BRICK_FENCE, NETHER_BRICK_FENCE, false);
    $this->generateBox($level, $boundingBox, 6, 6, 4, 6, 6, 7, NETHER_BRICK_FENCE, NETHER_BRICK_FENCE, false);
    $this->placeBlock($level, NETHER_BRICK_FENCE, 0, 6, 8, $boundingBox);
    $this->placeBlock($level, NETHER_BRICK_FENCE, 6, 6, 8, $boundingBox);
    $this->generateBox($level, $boundingBox, 1, 6, 8, 5, 6, 8, NETHER_BRICK_FENCE, NETHER_BRICK_FENCE, false);
    $this->placeBlock($level, NETHER_BRICK_FENCE, 1, 7, 8, $boundingBox);
    $this->generateBox($level, $boundingBox, 2, 7, 8, 4, 7, 8, NETHER_BRICK_FENCE, NETHER_BRICK_FENCE, false);
    $this->placeBlock($level, NETHER_BRICK_FENCE, 5, 7, 8, $boundingBox);
    $this->placeBlock($level, NETHER_BRICK_FENCE, 2, 8, 8, $boundingBox);
    $this->placeBlock($level, NETHER_BRICK_FENCE, 3, 8, 8, $boundingBox);
    $this->placeBlock($level, NETHER_BRICK_FENCE, 4, 8, 8, $boundingBox);

    if (!$this->hasPlacedSpawner) {
      $vec = new BlockVector3($this->getWorldX(3, 5), $this->getWorldY(5), $this->getWorldZ(3, 5));
      if ($boundingBox->isInside($vec)) {
        $this->hasPlacedSpawner = true;
        $level->setBlockIdAt($vec->x, $vec->y, $vec->z, SPAWNER);
        $level->setBlockDataAt($vec->x, $vec->y, $vec->z, SPAWNER->getDamage());

        $chunk = $level->getChunk($vec->x >> 4, $vec->z >> 4);
        if($chunk !== null) {
          Server::getInstance()->getScheduler()->scheduleTask(
            new BlockActorSpawnTask($chunk->getProvider()->getLevel(),
              BlockEntity::createBlockEntity("MobSpawner", $vec->asVector3())->setSpawnEntityType(Entity::BLAZE)
            )
          );
        }
      }
    }

    for ($x = 0; $x <= 6; ++$x) {
      for ($z = 0; $z <= 6; ++$z) {
        $this->fillColumnDown($level, NETHER_BRICKS, $x, -1, $z, $boundingBox);
      }
    }

    return true;
  }
}

class CastleEntrance extends NetherBridgePiece {

  public function __construct(int $genDepth, Random $random, BoundingBox $boundingBox, int $orientation, ?CompoundTag $tag = null) {
    parent::__construct($genDepth, $tag);
    $this->setOrientation($orientation);
    $this->boundingBox = $boundingBox;
  }

  public function getType(): string {
    return "NeCE";
  }

  public function addChildren(StructurePiece $piece, array &$pieces, Random $random): void {
    $this->generateChildForward($piece, $pieces, $random, 5, 3, true);
  }

  public static function createPiece(array $pieces, Random $random, int $x, int $y, int $z, int $orientation, int $genDepth): ?CastleEntrance {
    $boundingBox = BoundingBox::orientBox($x, $y, $z, -5, -3, 0, 13, 14, 13, $orientation);
    return NetherBridgePiece::isOkBox($boundingBox) && StructurePiece::findCollisionPiece($pieces, $boundingBox) === null ?
      new CastleEntrance($genDepth, $random, $boundingBox, $orientation) : null;
  }

  public function postProcess(ChunkManager $level, Random $random, BoundingBox $boundingBox, int $chunkX, int $chunkZ): bool {
    $this->generateBox($level, $boundingBox, 0, 3, 0, 12, 4, 12, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 0, 5, 0, 12, 13, 12, Block::get(Block::AIR), Block::get(Block::AIR), false);
    $this->generateBox($level, $boundingBox, 0, 5, 0, 1, 12, 12, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 11, 5, 0, 12, 12, 12, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 2, 5, 11, 4, 12, 12, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 8, 5, 11, 10, 12, 12, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 5, 9, 11, 7, 12, 12, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 2, 5, 0, 4, 12, 1, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 8, 5, 0, 10, 12, 1, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 5, 9, 0, 7, 12, 1, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 2, 11, 2, 10, 12, 10, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 5, 8, 0, 7, 8, 0, NETHER_BRICK_FENCE, NETHER_BRICK_FENCE, false);

    for ($i = 1; $i <= 11; $i += 2) {
      $this->generateBox($level, $boundingBox, $i, 10, 0, $i, 11, 0, NETHER_BRICK_FENCE, NETHER_BRICK_FENCE, false);
      $this->generateBox($level, $boundingBox, $i, 10, 12, $i, 11, 12, NETHER_BRICK_FENCE, NETHER_BRICK_FENCE, false);
      $this->generateBox($level, $boundingBox, 0, 10, $i, 0, 11, $i, NETHER_BRICK_FENCE, NETHER_BRICK_FENCE, false);
      $this->generateBox($level, $boundingBox, 12, 10, $i, 12, 11, $i, NETHER_BRICK_FENCE, NETHER_BRICK_FENCE, false);
      $this->placeBlock($level, NETHER_BRICKS, $i, 13, 0, $boundingBox);
      $this->placeBlock($level, NETHER_BRICKS, $i, 13, 12, $boundingBox);
      $this->placeBlock($level, NETHER_BRICKS, 0, 13, $i, $boundingBox);
      $this->placeBlock($level, NETHER_BRICKS, 12, 13, $i, $boundingBox);

      if ($i != 11) {
        $this->placeBlock($level, NETHER_BRICK_FENCE, $i + 1, 13, 0, $boundingBox);
        $this->placeBlock($level, NETHER_BRICK_FENCE, $i + 1, 13, 12, $boundingBox);
        $this->placeBlock($level, NETHER_BRICK_FENCE, 0, 13, $i + 1, $boundingBox);
        $this->placeBlock($level, NETHER_BRICK_FENCE, 12, 13, $i + 1, $boundingBox);
      }
    }

    $this->placeBlock($level, NETHER_BRICK_FENCE, 0, 13, 0, $boundingBox);
    $this->placeBlock($level, NETHER_BRICK_FENCE, 0, 13, 12, $boundingBox);
    $this->placeBlock($level, NETHER_BRICK_FENCE, 12, 13, 12, $boundingBox);
    $this->placeBlock($level, NETHER_BRICK_FENCE, 12, 13, 0, $boundingBox);

    for ($z = 3; $z <= 9; $z += 2) {
      $this->generateBox($level, $boundingBox, 1, 7, $z, 1, 8, $z, NETHER_BRICK_FENCE, NETHER_BRICK_FENCE, false);
      $this->generateBox($level, $boundingBox, 11, 7, $z, 11, 8, $z, NETHER_BRICK_FENCE, NETHER_BRICK_FENCE, false);
    }

    $this->generateBox($level, $boundingBox, 4, 2, 0, 8, 2, 12, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 0, 2, 4, 12, 2, 8, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 4, 0, 0, 8, 1, 3, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 4, 0, 9, 8, 1, 12, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 0, 0, 4, 3, 1, 8, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 9, 0, 4, 12, 1, 8, NETHER_BRICKS, NETHER_BRICKS, false);

    for ($x = 4; $x <= 8; ++$x) {
      for ($l = 0; $l <= 2; ++$l) {
        $this->fillColumnDown($level, NETHER_BRICKS, $x, -1, $l, $boundingBox);
        $this->fillColumnDown($level, NETHER_BRICKS, $x, -1, 12 - $l, $boundingBox);
      }
    }

    for ($x = 0; $x <= 2; ++$x) {
      for ($n = 4; $n <= 8; ++$n) {
        $this->fillColumnDown($level, NETHER_BRICKS, $x, -1, $n, $boundingBox);
        $this->fillColumnDown($level, NETHER_BRICKS, 12 - $x, -1, $n, $boundingBox);
      }
    }

    $this->generateBox($level, $boundingBox, 5, 5, 5, 7, 5, 7, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 6, 1, 6, 6, 4, 6, Block::get(Block::AIR), Block::get(Block::AIR), false);
    $this->placeBlock($level, NETHER_BRICKS, 6, 0, 6, $boundingBox);
    $this->placeBlock($level, $LAVA, 6, 5, 6, $boundingBox);

    $vec = new BlockVector3($this->getWorldX(6, 6), $this->getWorldY(5), $this->getWorldZ(6, 6));
    if ($boundingBox->isInside($vec)) {
      LiquidUpdater::lavaSpread($level, $vec);
    }

    return true;
  }
}

class CastleStalkRoom extends NetherBridgePiece {

  public function __construct($genDepth, $boundingBox, $orientation, ?CompoundTag $tag = null) {
    parent::__construct($genDepth, $tag);
    $this->setOrientation($orientation);
    $this->boundingBox = $boundingBox;
  }

  public function getType(): string {
    return "NeCSR";
  }

  public function addChildren(StructurePiece $piece, array &$pieces, Random $random): void {
    $this->generateChildForward($piece, $pieces, $random, 5, 3, true);
    $this->generateChildForward($piece, $pieces, $random, 5, 11, true);
  }

  public static function createPiece($pieces, $x, $y, $z, $orientation, $genDepth) {
    $boundingBox = BoundingBox::orientBox($x, $y, $z, -5, -3, 0, 13, 14, 13, $orientation);
    if (NetherBridgePiece::isOkBox($boundingBox) && StructurePiece::findCollisionPiece($pieces, $boundingBox) === null) {
        return new CastleStalkRoom($genDepth, $boundingBox, $orientation);
    } else {
        return null;
    }
  }

    public function postProcess(ChunkManager $level, Random $random, BoundingBox $boundingBox, int $chunkX, int $chunkZ): bool{
        $this->generateBox($level, $boundingBox, 0, 3, 0, 12, 4, 12, NETHER_BRICKS, NETHER_BRICKS, false);
        $this->generateBox($level, $boundingBox, 0, 5, 0, 12, 13, 12, Block::get(Block::AIR), Block::get(Block::AIR), false);
        $this->generateBox($level, $boundingBox, 0, 5, 0, 1, 12, 12, NETHER_BRICKS, NETHER_BRICKS, false);
        $this->generateBox($level, $boundingBox, 11, 5, 0, 12, 12, 12, NETHER_BRICKS, NETHER_BRICKS, false);
        $this->generateBox($level, $boundingBox, 2, 5, 11, 4, 12, 12, NETHER_BRICKS, NETHER_BRICKS, false);
        $this->generateBox($level, $boundingBox, 8, 5, 11, 10, 12, 12, NETHER_BRICKS, NETHER_BRICKS, false);
        $this->generateBox($level, $boundingBox, 5, 9, 11, 7, 12, 12, NETHER_BRICKS, NETHER_BRICKS, false);
        $this->generateBox($level, $boundingBox, 2, 5, 0, 4, 12, 1, NETHER_BRICKS, NETHER_BRICKS, false);
        $this->generateBox($level, $boundingBox, 8, 5, 0, 10, 12, 1, NETHER_BRICKS, NETHER_BRICKS, false);
        $this->generateBox($level, $boundingBox, 5, 9, 0, 7, 12, 1, NETHER_BRICKS, NETHER_BRICKS, false);
        $this->generateBox($level, $boundingBox, 2, 11, 2, 10, 12, 10, NETHER_BRICKS, NETHER_BRICKS, false);

        for ($i = 1; $i <= 11; $i += 2) {
            $this->generateBox($level, $boundingBox, $i, 10, 0, $i, 11, 0, NETHER_BRICK_FENCE, NETHER_BRICK_FENCE, false);
            $this->generateBox($level, $boundingBox, $i, 10, 12, $i, 11, 12, NETHER_BRICK_FENCE, NETHER_BRICK_FENCE, false);
            $this->generateBox($level, $boundingBox, 0, 10, $i, 0, 11, $i, NETHER_BRICK_FENCE, NETHER_BRICK_FENCE, false);
            $this->generateBox($level, $boundingBox, 12, 10, $i, 12, 11, $i, NETHER_BRICK_FENCE, NETHER_BRICK_FENCE, false);
            $this->placeBlock($level, NETHER_BRICKS, $i, 13, 0, $boundingBox);
            $this->placeBlock($level, NETHER_BRICKS, $i, 13, 12, $boundingBox);
            $this->placeBlock($level, NETHER_BRICKS, 0, 13, $i, $boundingBox);
            $this->placeBlock($level, NETHER_BRICKS, 12, 13, $i, $boundingBox);

            if ($i != 11) {
                $this->placeBlock($level, NETHER_BRICK_FENCE, $i + 1, 13, 0, $boundingBox);
                $this->placeBlock($level, NETHER_BRICK_FENCE, $i + 1, 13, 12, $boundingBox);
                $this->placeBlock($level, NETHER_BRICK_FENCE, 0, 13, $i + 1, $boundingBox);
                $this->placeBlock($level, NETHER_BRICK_FENCE, 12, 13, $i + 1, $boundingBox);
            }
        }

        $this->placeBlock($level, NETHER_BRICK_FENCE, 0, 13, 0, $boundingBox);
        $this->placeBlock($level, NETHER_BRICK_FENCE, 0, 13, 12, $boundingBox);
        $this->placeBlock($level, NETHER_BRICK_FENCE, 12, 13, 12, $boundingBox);
        $this->placeBlock($level, NETHER_BRICK_FENCE, 12, 13, 0, $boundingBox);

        for ($z = 3; $z <= 9; $z += 2) {
            $this->generateBox($level, $boundingBox, 1, 7, $z, 1, 8, $z, NETHER_BRICK_FENCE, NETHER_BRICK_FENCE, false);
            $this->generateBox($level, $boundingBox, 11, 7, $z, 11, 8, $z, NETHER_BRICK_FENCE, NETHER_BRICK_FENCE, false);
        }

        $statrsN = new Block(Block::NETHER_BRICKS_STAIRS, WeirdoDirection::NORTH);
        for ($y = 0; $y <= 6; ++$y) {
            $z = $y + 4;

            for ($x = 5; $x <= 7; ++$x) {
                $this->placeBlock($level, $statrsN, $x, 5 + $y, $z, $boundingBox);
            }

            if ($z >= 5 && $z <= 8) {
                $this->generateBox($level, $boundingBox, 5, 5, $z, 7, $y + 4, $z, NETHER_BRICKS, NETHER_BRICKS, false);
            } else if (z >= 9 && z <= 10) {
                $this->generateBox($level, $boundingBox, 5, 8, $z, 7, $y + 4, $z, NETHER_BRICKS, NETHER_BRICKS, false);
            }

            if ($y >= 1) {
                $this->generateBox($level, $boundingBox, 5, 6 + $y, $z, 7, 9 + $y, $z, Block::get(Block::AIR), Block::get(Block::AIR), false);
            }
        }

        for ($x = 5; $x <= 7; ++$x) {
            $this->placeBlock($level, $statrsN, $x, 12, 11, $boundingBox);
        }

        $this->generateBox($level, $boundingBox, 5, 6, 7, 5, 7, 7, NETHER_BRICK_FENCE, NETHER_BRICK_FENCE, false);
        $this->generateBox($level, $boundingBox, 7, 6, 7, 7, 7, 7, NETHER_BRICK_FENCE, NETHER_BRICK_FENCE, false);
        $this->generateBox($level, $boundingBox, 5, 13, 12, 7, 13, 12, Block::get(Block::AIR), Block::get(Block::AIR), false);
        $this->generateBox($level, $boundingBox, 2, 5, 2, 3, 5, 3, NETHER_BRICKS, NETHER_BRICKS, false);
        $this->generateBox($level, $boundingBox, 2, 5, 9, 3, 5, 10, NETHER_BRICKS, NETHER_BRICKS, false);
        $this->generateBox($level, $boundingBox, 2, 5, 4, 2, 5, 8, NETHER_BRICKS, NETHER_BRICKS, false);
        $this->generateBox($level, $boundingBox, 9, 5, 2, 10, 5, 3, NETHER_BRICKS, NETHER_BRICKS, false);
        $this->generateBox($level, $boundingBox, 9, 5, 9, 10, 5, 10, NETHER_BRICKS, NETHER_BRICKS, false);
        $this->generateBox($level, $boundingBox, 10, 5, 4, 10, 5, 8, NETHER_BRICKS, NETHER_BRICKS, false);
        $statrsW = new Block(Block::NETHER_BRICKS_STAIRS, WeirdoDirection::WEST);
        $this->placeBlock($level, $statrsW, 4, 5, 2, $boundingBox);
        $this->placeBlock($level, $statrsW, 4, 5, 3, $boundingBox);
        $this->placeBlock($level, $statrsW, 4, 5, 9, $boundingBox);
        $this->placeBlock($level, $statrsW, 4, 5, 10, $boundingBox);
        $statrsE = new Block(Block::NETHER_BRICKS_STAIRS, WeirdoDirection::EAST);
        $this->placeBlock($level, $statrsE, 8, 5, 2, $boundingBox);
        $this->placeBlock($level, $statrsE, 8, 5, 3, $boundingBox);
        $this->placeBlock($level, $statrsE, 8, 5, 9, $boundingBox);
        $this->placeBlock($level, $statrsE, 8, 5, 10, $boundingBox);
        $this->generateBox($level, $boundingBox, 3, 4, 4, 4, 4, 8, SOUL_SAND, SOUL_SAND, false);
        $this->generateBox($level, $boundingBox, 8, 4, 4, 9, 4, 8, SOUL_SAND, SOUL_SAND, false);
        $this->generateBox($level, $boundingBox, 3, 5, 4, 4, 5, 8, NETHER_WART, NETHER_WART, false);
        $this->generateBox($level, $boundingBox, 8, 5, 4, 9, 5, 8, NETHER_WART, NETHER_WART, false);
        $this->generateBox($level, $boundingBox, 4, 2, 0, 8, 2, 12, NETHER_BRICKS, NETHER_BRICKS, false);
        $this->generateBox($level, $boundingBox, 0, 2, 4, 12, 2, 8, NETHER_BRICKS, NETHER_BRICKS, false);
        $this->generateBox($level, $boundingBox, 4, 0, 0, 8, 1, 3, NETHER_BRICKS, NETHER_BRICKS, false);
        $this->generateBox($level, $boundingBox, 4, 0, 9, 8, 1, 12, NETHER_BRICKS, NETHER_BRICKS, false);
        $this->generateBox($level, $boundingBox, 0, 0, 4, 3, 1, 8, NETHER_BRICKS, NETHER_BRICKS, false);
        $this->generateBox($level, $boundingBox, 9, 0, 4, 12, 1, 8, NETHER_BRICKS, NETHER_BRICKS, false);

        for ($x = 4; $x <= 8; ++$x) {
            for ($z = 0; $z <= 2; ++$z) {
                $this->fillColumnDown($level, NETHER_BRICKS, $x, -1, $z, $boundingBox);
                $this->fillColumnDown($level, NETHER_BRICKS, $x, -1, 12 - $z, $boundingBox);
            }
        }

        for ($x = 0; $x <= 2; ++$x) {
            for ($z = 4; $z <= 8; ++$z) {
                $this->fillColumnDown($level, NETHER_BRICKS, $x, -1, $z, $boundingBox);
                $this->fillColumnDown($level, NETHER_BRICKS, 12 - $x, -1, $z, $boundingBox);
            }
        }

        return true;
    }
}

class CastleSmallCorridorPiece extends NetherBridgePiece {

  public function __construct($genDepth, $boundingBox, $orientation, ?CompoundTag $tag = null) {
    parent::__construct($genDepth, $tag);
    $this->setOrientation($orientation);
    $this->boundingBox = $boundingBox;
  }

  public function getType() {
    return "NeSC";
  }

  public function addChildren(StructurePiece $piece, array &$pieces, Random $random) {
    $this->generateChildForward($piece, $pieces, $random, 1, 0, true);
  }

  public static function createPiece(array $pieces, $x, $y, $z, $orientation, $genDepth) {
    $boundingBox = BoundingBox::orientBox($x, $y, $z, -1, 0, 0, 5, 7, 5, $orientation);
    return NetherBridgePiece::isOkBox($boundingBox) && StructurePiece::findCollisionPiece($pieces, $boundingBox) == null ?
      new CastleSmallCorridorPiece($genDepth, $boundingBox, $orientation) : null;
  }

  public function postProcess(ChunkManager $level, Random $random, BoundingBox $boundingBox, $chunkX, $chunkZ) {
    $this->generateBox($level, $boundingBox, 0, 0, 0, 4, 1, 4, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 0, 2, 0, 4, 5, 4, Block::get(Block::AIR), Block::get(Block::AIR), false);
    $this->generateBox($level, $boundingBox, 0, 2, 0, 0, 5, 4, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 4, 2, 0, 4, 5, 4, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 0, 3, 1, 0, 4, 1, NETHER_BRICK_FENCE, NETHER_BRICK_FENCE, false);
    $this->generateBox($level, $boundingBox, 0, 3, 3, 0, 4, 3, NETHER_BRICK_FENCE, NETHER_BRICK_FENCE, false);
    $this->generateBox($level, $boundingBox, 4, 3, 1, 4, 4, 1, NETHER_BRICK_FENCE, NETHER_BRICK_FENCE, false);
    $this->generateBox($level, $boundingBox, 4, 3, 3, 4, 4, 3, NETHER_BRICK_FENCE, NETHER_BRICK_FENCE, false);
    $this->generateBox($level, $boundingBox, 0, 6, 0, 4, 6, 4, NETHER_BRICKS, NETHER_BRICKS, false);

    for ($x = 0; $x <= 4; ++$x) {
      for ($z = 0; $z <= 4; ++$z) {
        $this->fillColumnDown($level, NETHER_BRICKS, $x, -1, $z, $boundingBox);
      }
    }

    return true;
  }
}

class CastleSmallCorridorCrossingPiece extends NetherBridgePiece {

  public function __construct(int $genDepth, BoundingBox $boundingBox, int $orientation, ?CompoundTag $tag = null) {
    parent::__construct($genDepth, $tag);
    $this->setOrientation($orientation);
    $this->boundingBox = $boundingBox;
  }

  public function getType(): string {
    return "NeSCSC";
  }

  public function addChildren(StructurePiece $piece, array &$pieces, Random $random): void {
    $this->generateChildForward($piece, $pieces, $random, 1, 0, true);
    $this->generateChildLeft($piece, $pieces, $random, 0, 1, true);
    $this->generateChildRight($piece, $pieces, $random, 0, 1, true);
  }

  public static function createPiece(array $pieces, int $x, int $y, int $z, int $orientation, int $genDepth): ?CastleSmallCorridorCrossingPiece {
    $boundingBox = BoundingBox::orientBox($x, $y, $z, -1, 0, 0, 5, 7, 5, $orientation);
    return NetherBridgePiece::isOkBox($boundingBox) && StructurePiece::findCollisionPiece($pieces, $boundingBox) === null ?
      new CastleSmallCorridorCrossingPiece($genDepth, $boundingBox, $orientation) : null;
  }

  public function postProcess(ChunkManager $level, Random $random, BoundingBox $boundingBox, int $chunkX, int $chunkZ): bool {
    $this->generateBox($level, $boundingBox, 0, 0, 0, 4, 1, 4, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 0, 2, 0, 4, 5, 4, Block::get(Block::AIR), Block::get(Block::AIR), false);
    $this->generateBox($level, $boundingBox, 0, 2, 0, 0, 5, 0, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 4, 2, 0, 4, 5, 0, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 0, 2, 4, 0, 5, 4, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 4, 2, 4, 4, 5, 4, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 0, 6, 0, 4, 6, 4, NETHER_BRICKS, NETHER_BRICKS, false);

    for ($x = 0; $x <= 4; ++$x) {
      for ($z = 0; $z <= 4; ++$z) {
        $this->fillColumnDown($level, NETHER_BRICKS, $x, -1, $z, $boundingBox);
      }
    }

    return true;
  }
}

class CastleSmallCorridorRightTurnPiece extends NetherBridgePiece {

  private $isNeedingChest;

  public function __construct(int $genDepth, Random $random, BoundingBox $boundingBox, int $orientation, ?CompoundTag $tag = null) {
    parent::__construct($genDepth, $tag);
    if($tag !== null){
      $this->isNeedingChest = $tag->getBoolean("Chest");
    }
    $this->setOrientation($orientation);
    $this->boundingBox = $boundingBox;
    $this->isNeedingChest = ($random->nextBoundedInt(3) == 0);
  }

  public function getType(): string {
    return "NeSCRT";
  }

  protected function addAdditionalSaveData(CompoundTag $tag): void {
    parent::addAdditionalSaveData($tag);
    $tag->setBoolean("Chest", $this->isNeedingChest);
  }

  public function addChildren(StructurePiece $piece, List<StructurePiece> $pieces, Random $random): void {
    $this->generateChildRight($piece, $pieces, $random, 0, 1, true);
  }

  public static function createPiece(List<StructurePiece> $pieces, Random $random, int $x, int $y, int $z, int $orientation, int $genDepth): ?CastleSmallCorridorRightTurnPiece {
    $boundingBox = BoundingBox::orientBox($x, $y, $z, -1, 0, 0, 5, 7, 5, $orientation);
    return NetherBridgePiece::isOkBox($boundingBox) && StructurePiece::findCollisionPiece($pieces, $boundingBox) == null ?
      new CastleSmallCorridorRightTurnPiece($genDepth, $random, $boundingBox, $orientation) : null;
  }

  public function postProcess(ChunkManager $level, Random $random, BoundingBox $boundingBox, int $chunkX, int $chunkZ): bool {
    $this->generateBox($level, $boundingBox, 0, 0, 0, 4, 1, 4, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 0, 2, 0, 4, 5, 4, Block::get(Block::AIR), Block::get(Block::AIR), false);
    $this->generateBox($level, $boundingBox, 0, 2, 0, 0, 5, 4, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 0, 3, 1, 0, 4, 1, NETHER_BRICK_FENCE, NETHER_BRICK_FENCE, false);
    $this->generateBox($level, $boundingBox, 0, 3, 3, 0, 4, 3, NETHER_BRICK_FENCE, NETHER_BRICK_FENCE, false);
    $this->generateBox($level, $boundingBox, 4, 2, 0, 4, 5, 0, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 1, 2, 4, 4, 5, 4, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 1, 3, 4, 1, 4, 4, NETHER_BRICK_FENCE, NETHER_BRICK_FENCE, false);
    $this->generateBox($level, $boundingBox, 3, 3, 4, 3, 4, 4, NETHER_BRICK_FENCE, NETHER_BRICK_FENCE, false);

    if ($this->isNeedingChest && $boundingBox->isInside(new Vector3($this->getWorldX(1, 3), $this->getWorldY(2), $this->getWorldZ(1, 3)))) {
      $this->isNeedingChest = false;

      $orientation = $this->getOrientation();
      $this->placeBlock($level, new Block(Block::CHEST, ($orientation == null ? Vector3::SIDE_NORTH : $orientation)->getOpposite()->getIndex()), 1, 2, 3, $boundingBox);

      $vec = new Vector3($this->getWorldX(1, 3), $this->getWorldY(2), $this->getWorldZ(1, 3));
      if ($boundingBox->isInside($vec)) {
        $chunk = $level->getChunk($vec->x >> 4, $vec->z >> 4);
        if ($chunk != null) {
          $nbt = BlockEntity::createNBT($vec, BlockEntity::CHEST);
          $itemList = new ListTag("Items");
          NetherBridgeChest::get()->create($itemList, $random);
          $nbt->setTag($itemList);
          Server::getInstance()->getScheduler()->scheduleTask(new BlockActorSpawnTask($chunk->getProvider()->getLevel(), $nbt));
        }
      }
    }

    $this->generateBox($level, $boundingBox, 0, 6, 0, 4, 6, 4, NETHER_BRICKS, NETHER_BRICKS, false);

    for ($x = 0; $x <= 4; ++$x) {
      for ($z = 0; $z <= 4; ++$z) {
        $this->fillColumnDown($level, NETHER_BRICKS, $x, -1, $z, $boundingBox);
      }
    }

    return true;
  }
}

class CastleSmallCorridorLeftTurnPiece extends NetherBridgePiece {

  private $isNeedingChest;

  public function __construct(int $genDepth, Random $random, BoundingBox $boundingBox, ?int $orientation = null, ?CompoundTag $tag = null) {
    parent::__construct($genDepth, $tag);
    if($tag !== null){
      $this->isNeedingChest = $nbt->getBoolean("Chest");
    }
    $this->setOrientation($orientation);
    $this->boundingBox = $boundingBox;
    $this->isNeedingChest = ($random->nextBoundedInt(3) == 0);
  }

  public function getType(): string {
    return "NeSCLT";
  }

  protected function addAdditionalSaveData(CompoundTag $nbt): void {
    parent::addAdditionalSaveData($nbt);
    $nbt->setBoolean("Chest", $this->isNeedingChest);
  }

  public function addChildren(StructurePiece $piece, array &$pieces, Random $random): void {
    $this->generateChildLeft($piece, $pieces, $random, 0, 1, true);
  }

  public static function createPiece(array &$pieces, Random $random, int $x, int $y, int $z, ?int $orientation, int $genDepth): ?CastleSmallCorridorLeftTurnPiece {
    $boundingBox = BoundingBox::orientBox($x, $y, $z, -1, 0, 0, 5, 7, 5, $orientation);
    if (!NetherBridgePiece::isOkBox($boundingBox) || StructurePiece::findCollisionPiece($pieces, $boundingBox) !== null) {
      return null;
    }
    return new CastleSmallCorridorLeftTurnPiece($genDepth, $random, $boundingBox, $orientation);
  }

  public function postProcess(ChunkManager $level, Random $random, BoundingBox $boundingBox, int $chunkX, int $chunkZ): bool {
    $this->generateBox($level, $boundingBox, 0, 0, 0, 4, 1, 4, Block::get(Block::NETHER_BRICKS), Block::get(Block::NETHER_BRICKS), false);
    $this->generateBox($level, $boundingBox, 0, 2, 0, 4, 5, 4, Block::get(Block::AIR), Block::get(Block::AIR), false);
    $this->generateBox($level, $boundingBox, 4, 2, 0, 4, 5, 4, Block::get(Block::NETHER_BRICKS), Block::get(Block::NETHER_BRICKS), false);
    $this->generateBox($level, $boundingBox, 4, 3, 1, 4, 4, 1, Block::get(Block::NETHER_BRICK_FENCE), Block::get(Block::NETHER_BRICK_FENCE), false);
    $this->generateBox($level, $boundingBox, 4, 3, 3, 4, 4, 3, Block::get(Block::NETHER_BRICK_FENCE), Block::get(Block::NETHER_BRICK_FENCE), false);
    $this->generateBox($level, $boundingBox, 0, 2, 0, 0, 5, 0, Block::get(Block::NETHER_BRICKS), Block::get(Block::NETHER_BRICKS), false);
    $this->generateBox($level, $boundingBox, 0, 2, 4, 3, 5, 4, Block::get(Block::NETHER_BRICKS), Block::get(Block::NETHER_BRICKS), false);
    $this->generateBox($level, $boundingBox, 1, 3, 4, 1, 4, 4, Block::get(Block::NETHER_BRICK_FENCE), Block::get(Block::NETHER_BRICK_FENCE), false);
    $this->generateBox($level, $boundingBox, 3, 3, 4, 3, 4, 4, Block::get(Block::NETHER_BRICK_FENCE), Block::get(Block::NETHER_BRICK_FENCE), false);

    if ($this->isNeedingChest && $boundingBox->isInside(new Vector3($this->getWorldX(3, 3), $this->getWorldY(2), $this->getWorldZ(3, 3)))) {
      $this->isNeedingChest = false;

      $orientation = $this->getOrientation();
      $this->placeBlock($level, Block::get(Block::CHEST, ($orientation === null ? Vector3::SIDE_NORTH : $orientation)->getOpposite()->getIndex()), 3, 2, 3, $boundingBox);

      $vec = new Vector3($this->getWorldX(3, 3), $this->getWorldY(2), $this->getWorldZ(3, 3));
      if ($boundingBox->isInside($vec)) {
        $chunk = $level->getChunk($vec->x >> 4, $vec->z >> 4);
        if ($chunk !== null) {
          $nbt = BlockEntity::createNBT($vec, BlockEntity::createBlockEntityData(BlockEntity::CHEST));
          $itemList = new ListTag("Items", [], NBT::TAG_Compound);
          NetherBridgeChest::get()->create($itemList, $random);
          $nbt->setTag($itemList);
          Server::getInstance()->getScheduler()->scheduleTask(new BlockActorSpawnTask($chunk->getProvider()->getLevel(), $nbt));
        }
      }
    }

    $this->generateBox($level, $boundingBox, 0, 6, 0, 4, 6, 4, Block::get(Block::NETHER_BRICKS), Block::get(Block::NETHER_BRICKS), false);

    for ($x = 0; $x <= 4; ++$x) {
      for ($z = 0; $z <= 4; ++$z) {
        $this->fillColumnDown($level, Block::get(Block::NETHER_BRICKS), $x, -1, $z, $boundingBox);
      }
    }

    return true;
  }
}


class CastleCorridorStairsPiece extends NetherBridgePiece {

  public function __construct(int $genDepth, BoundingBox $boundingBox, int $orientation, ?CompoundTag $tag = null) {
    parent::__construct($genDepth, $tag);
    $this->setOrientation($orientation);
    $this->boundingBox = $boundingBox;
  }

  public function getType(): string {
    return "NeCCS";
  }

  public function addChildren(StructurePiece $piece, array &$pieces, Random $random): void {
    $this->generateChildForward($piece, $pieces, $random, 1, 0, true);
  }

  public static function createPiece(array $pieces, int $x, int $y, int $z, int $orientation, int $genDepth): ?CastleCorridorStairsPiece {
    $boundingBox = BoundingBox::orientBox($x, $y, $z, -1, -7, 0, 5, 14, 10, $orientation);
    return NetherBridgePiece::isOkBox($boundingBox) && StructurePiece::findCollisionPiece($pieces, $boundingBox) === null ?
      new CastleCorridorStairsPiece($genDepth, $boundingBox, $orientation) : null;
  }

  public function postProcess(ChunkManager $level, Random $random, BoundingBox $boundingBox, int $chunkX, int $chunkZ): bool {
    $stairsS = new Block(Block::NETHER_BRICKS_STAIRS, WeirdoDirection::SOUTH());
    for ($i = 0; $i <= 9; ++$i) {
      $maxY = max(1, 7 - $i);
      $miny = min(max($maxY + 5, 14 - $i), 13);

      $this->generateBox($level, $boundingBox, 0, 0, $i, 4, $maxY, $i, NETHER_BRICKS, NETHER_BRICKS, false);
      $this->generateBox($level, $boundingBox, 1, $maxY + 1, $i, 3, $miny - 1, $i, function () { return Block::get(Block::AIR); }, function () { return Block::get(Block::AIR); }, false);

      if ($i <= 6) {
        $this->placeBlock($level, $stairsS, 1, $maxY + 1, $i, $boundingBox);
        $this->placeBlock($level, $stairsS, 2, $maxY + 1, $i, $boundingBox);
        $this->placeBlock($level, $stairsS, 3, $maxY + 1, $i, $boundingBox);
      }

      $this->generateBox($level, $boundingBox, 0, $miny, $i, 4, $miny, $i, NETHER_BRICKS, NETHER_BRICKS, false);
      $this->generateBox($level, $boundingBox, 0, $maxY + 1, $i, 0, $miny - 1, $i, NETHER_BRICKS, NETHER_BRICKS, false);
      $this->generateBox($level, $boundingBox, 4, $maxY + 1, $i, 4, $miny - 1, $i, NETHER_BRICKS, NETHER_BRICKS, false);

      if (($i & 0x1) === 0x0) {
        $this->generateBox($level, $boundingBox, 0, $maxY + 2, $i, 0, $maxY + 3, $i, NETHER_BRICK_FENCE, NETHER_BRICK_FENCE, false);
        $this->generateBox($level, $boundingBox, 4, $maxY + 2, $i, 4, $maxY + 3, $i, NETHER_BRICK_FENCE, NETHER_BRICK_FENCE, false);
      }

      for ($x = 0; $x <= 4; ++$x) {
        $this->fillColumnDown($level, NETHER_BRICKS, $x, -1, $i, $boundingBox);
      }
    }
    return true;
  }
}


class CastleCorridorTBalconyPiece extends NetherBridgePiece {

  public function __construct($genDepth, $boundingBox, $orientation, ?CompoundTag $tag = null) {
    parent::__construct($genDepth, $tag);
    $this->setOrientation($orientation);
    $this->boundingBox = $boundingBox;
  }

  public function getType() {
    return "NeCTB";
  }

  public function addChildren(StructurePiece $piece, &$pieces, Random $random) {
    $horizontalOffset = 1;
    $orientation = $this->getOrientation();
    if ($orientation == Vector3::SIDE_WEST || $orientation == Vector3::SIDE_NORTH) {
      $horizontalOffset = 5;
    }

    $this->generateChildLeft($piece, $pieces, $random, 0, $horizontalOffset, $random->nextBoundedInt(8) > 0);
    $this->generateChildRight($piece, $pieces, $random, 0, $horizontalOffset, $random->nextBoundedInt(8) > 0);
  }

  public static function createPiece(&$pieces, $x, $y, $z, $orientation, $genDepth) {
    $boundingBox = BoundingBox::orientBox($x, $y, $z, -3, 0, 0, 9, 7, 9, $orientation);
    return NetherBridgePiece::isOkBox($boundingBox) && StructurePiece::findCollisionPiece($pieces, $boundingBox) == null ?
      new CastleCorridorTBalconyPiece($genDepth, $boundingBox, $orientation) : null;
  }

  public function postProcess(ChunkManager $level, Random $random, BoundingBox $boundingBox, $chunkX, $chunkZ) {
    $this->generateBox($level, $boundingBox, 0, 0, 0, 8, 1, 8, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 0, 2, 0, 8, 5, 8, Block::get(Block::AIR), Block::get(Block::AIR), false);
    $this->generateBox($level, $boundingBox, 0, 6, 0, 8, 6, 5, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 0, 2, 0, 2, 5, 0, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 6, 2, 0, 8, 5, 0, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 1, 3, 0, 1, 4, 0, NETHER_BRICK_FENCE, NETHER_BRICK_FENCE, false);
    $this->generateBox($level, $boundingBox, 7, 3, 0, 7, 4, 0, NETHER_BRICK_FENCE, NETHER_BRICK_FENCE, false);
    $this->generateBox($level, $boundingBox, 0, 2, 4, 8, 2, 8, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 1, 1, 4, 2, 2, 4, Block::get(Block::AIR), Block::get(Block::AIR), false);
    $this->generateBox($level, $boundingBox, 6, 1, 4, 7, 2, 4, Block::get(Block::AIR), Block::get(Block::AIR), false);
    $this->generateBox($level, $boundingBox, 1, 3, 8, 7, 3, 8, NETHER_BRICK_FENCE, NETHER_BRICK_FENCE, false);
    $this->placeBlock($level, NETHER_BRICK_FENCE, 0, 3, 8, $boundingBox);
    $this->placeBlock($level, NETHER_BRICK_FENCE, 8, 3, 8, $boundingBox);
    $this->generateBox($level, $boundingBox, 0, 3, 6, 0, 3, 7, NETHER_BRICK_FENCE, NETHER_BRICK_FENCE, false);
    $this->generateBox($level, $boundingBox, 8, 3, 6, 8, 3, 7, NETHER_BRICK_FENCE, NETHER_BRICK_FENCE, false);
    $this->generateBox($level, $boundingBox, 0, 3, 4, 0, 5, 5, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 8, 3, 4, 8, 5, 5, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 1, 3, 5, 2, 5, 5, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 6, 3, 5, 7, 5, 5, NETHER_BRICKS, NETHER_BRICKS, false);
    $this->generateBox($level, $boundingBox, 1, 4, 5, 1, 5, 5, NETHER_BRICK_FENCE, NETHER_BRICK_FENCE, false);
    $this->generateBox($level, $boundingBox, 7, 4, 5, 7, 5, 5, NETHER_BRICK_FENCE, NETHER_BRICK_FENCE, false);

    for ($x = 0; $x <= 8; ++$x) {
      for ($z = 0; $z <= 5; ++$z) {
        $this->fillColumnDown($level, NETHER_BRICKS, $x, -1, $z, $boundingBox);
      }
    }

    return true;
  }
}
