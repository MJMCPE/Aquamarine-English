<?php

namespace pocketmine\level\generator\ender\populator;

use pocketmine\block\Block;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\populator\Populator;
use pocketmine\utils\Random;
use pocketmine\level\generator\ender\Ender;

class EndIsland extends Populator {

	private Ender $end;

	public function __construct(Ender $end){
		$this->end = $end;
	}

  public function populate(ChunkManager $level, int $chunkX, int $chunkZ, Random $random): void{
      if (pow($chunkX, 2) + pow($chunkZ, 2) <= 4096) {
        return;
      }
			$x = $chunkX << 4;
			$z = $chunkZ << 4;
      if ($random->nextBoundedInt(25) === 0 and $this->end->getIslandHeight($chunkX, $chunkZ) < -20 and $this->getHighestBlockAt($level, $x, $z) === -1){
        $this->generate($level, $x, $z, $random);
      }
  }

  private function generate(ChunkManager $level, $x, $z, Random $random) {
      $x += $random->nextBoundedInt(16) + 8;
      $z += $random->nextBoundedInt(16) + 8;
      $y = 55 + $random->nextBoundedInt(16);

      $f = $random->nextBoundedInt(3) + 4;
      for ($i = 0; $f > 0.5; --$i) {
          for ($j = (int) floor(-$f); $j <= ceil($f); ++$j) {
              for ($k = (int) floor(-$f); $k <= ceil($f); ++$k) {
                  if (pow($j, 2) + pow($k, 2) <= pow($f + 1, 2)) {
                      $level->setBlockIdAt($x + $j, $y + $i, $z + $k, Block::END_STONE);
                  }
              }
          }
          $f -= $random->nextBoundedInt(2) + 0.5;
      }
  }

	private function getHighestBlockAt(ChunkManager $level, int $x, int $z): int{
		for($y = 128; $y > 0; --$y){
			if($level->getBlockIdAt($x, $y, $z) !== Block::AIR){
				return $y;
			}
		}
		return -1;
	}
}
