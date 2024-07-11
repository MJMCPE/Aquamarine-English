<?php

namespace pocketmine\level\generator\ender;

use pocketmine\block\Block;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\biome\Biome;
use pocketmine\level\Level;
use pocketmine\level\Position;
use pocketmine\level\generator\ender\populator\{EnderPilar, EnderPortal, SpawnPlace, ChorusPlant, EndIsland, EndGateway};
use pocketmine\level\generator\ender\noise\{NoiseGeneratorOctaves, SimplexNoise};
use pocketmine\level\generator\Generator;
use pocketmine\level\generator\noise\Simplex;
use pocketmine\level\generator\populator\Populator;
use pocketmine\math\Vector3;
use pocketmine\utils\Random;

class Ender extends Generator {
  public const MIN_BASE_ISLAND_HEIGHT = 30;
	public const MAX_BASE_ISLAND_HEIGHT = 70;
	public const CENTER_X = 0;
	public const CENTER_Z = 0;
	public const ISLAND_RADIUS = 100;

  private int $emptyHeight = 32;
  private int $emptyAmplitude = 1;
  private float $density = 0.6;
	private array $populators = [];
  private Simplex $noiseBase;
  private ChunkManager $level;
  private Random $random;
  private Simplex $islandNoise;
  private Simplex $noiseBaseLands;

  public function getName(): string{
    return "Ender";
  }

  public function getSettings(): array{
    return [];
  }

  public function __construct(array $settings = []){}

  public function init(ChunkManager $level, Random $random){
    $this->level = $level;
    $this->random = $random;
    $this->random->setSeed($this->level->getSeed());
    $this->noiseBase = new Simplex($this->random, 4, 1 / 4, 1 / 64);
    $this->noiseBaseLands = new Simplex($this->random, 4, 1 / 4, 1 / 200);
    $this->islandNoise = new Simplex($this->random, 4, 1 / 16, 1 / 64);
    for($i = 0; $i < 10; ++$i) {
        $this->populators[] = new EnderPilar(
          round(42 * cos(2 * (-M_PI + (M_PI / 10) * $i))),
          round(42 * sin(2 * (-M_PI + (M_PI / 10) * $i))),
          round(2 + $i / 3),
          round(76 + $i * 3),
          $i === 1 or $i === 5
        );
    }
    $this->populators[] = new EndIsland;
    $this->populators[] = new ChorusPlant;
    $this->populators[] = new EnderPortal;
    $this->populators[] = new SpawnPlace;
    $this->populators[] = new EndGateway;
  }

	public function generateChunk($chunkX, $chunkZ) {
		$this->random->setSeed(0xa6fe78dc ^ ($chunkX << 8) ^ $chunkZ ^ $this->level->getSeed());
		$chunk = $this->level->getChunk($chunkX, $chunkZ);
    $noise = Generator::getFastNoise3D($this->noiseBase, 16, 128, 16, 4, 8, 4, $chunkX * 16, 0, $chunkZ * 16);
    $noiseLands = Generator::getFastNoise3D($this->noiseBaseLands, 16, 128, 16, 4, 8, 4, $chunkX * 16, 0, $chunkZ * 16);
		$baseX = $chunkX * 16;
		$baseZ = $chunkZ * 16;
		for($x = 0; $x < 16; ++$x){
			$absoluteX = $baseX + $x;
			for($z = 0; $z < 16; ++$z){
				$absoluteZ = $baseZ + $z;
				$chunk->setBiomeId($x, $z, Biome::END);

        if(($absoluteX - self::CENTER_X) ** 2 + ($absoluteZ - self::CENTER_Z) ** 2 > self::ISLAND_RADIUS ** 3){
          $void = true;
          for($y = 0; $y < 128; ++$y){
            if($y > 45){
              $noiseValue = (abs(50 - $y) / 50) * 3 - $noiseLands[$x][$z][$y];
              $noiseValue -= 1 - $this->density;
              if($noiseValue < -0.55){
                $chunk->setBlockId($x, $y, $z, Block::END_STONE);
              }
            }else{
              $noiseValue = (abs(50 - $y) / 50) * 0.5 - $noiseLands[$x][$z][$y];
              $noiseValue -= 1 - $this->density;
              if($noiseValue < -0.55){
                $chunk->setBlockId($x, $y + 5, $z, Block::END_STONE);
              }
            }
          }
        }elseif(($absoluteX - self::CENTER_X) ** 2 + ($absoluteZ - self::CENTER_Z) ** 2 < self::ISLAND_RADIUS ** 2.1){
          $radius = $absoluteX ** 2 + $absoluteZ ** 2;
          $percentage = (self::ISLAND_RADIUS ** 2.1 / ($radius + 0.0001));
          for($y = 0; $y < 30; ++$y){
            $noiseValue = (abs(0 - $y) / 20) * $percentage - $noise[$x][$z][$y];
            $noiseValue -= 1 - $this->density;
            $noiseValue = -0.15 - $noiseValue;
            if($noiseValue < -0.2){
              $chunk->setBlockId($x, self::MIN_BASE_ISLAND_HEIGHT + $y - 5, $z, Block::END_STONE);
              $chunk->setBlockId($x, self::MAX_BASE_ISLAND_HEIGHT - $y + 5, $z, Block::END_STONE);
            }
          }
        }else{
          for($y = 0; $y < 128; ++$y){
            $chunk->setBlockId($x, $y, $z, Block::AIR);
          }
        }
			}
		}
	}

  public function populateChunk($chunkX, $chunkZ){
    $this->random->setSeed(0xa6fe78dc ^ ($chunkX << 8) ^ $chunkZ ^ $this->level->getSeed());
    foreach ($this->populators as $populator) {
      $populator->populate($this->level, $chunkX, $chunkZ, $this->random, $this);
    }

    $chunk = $this->level->getChunk($chunkX, $chunkZ);
    $biome = Biome::getBiome($chunk->getBiomeId(7, 7));
    $biome->populateChunk($this->level, $chunkX, $chunkZ, $this->random, $this);
  }

  public function getIslandHeight(int $chunkX, int $chunkZ): float{
    $xx = ($chunkX << 1) + 1;
    $zz = ($chunkZ << 1) + 1;
    $height = (float) (100 - sqrt(pow($xx, 2) + pow($zz, 2)) * 8);
    if ($height > 80) {
      $height = 80;
    }
    if ($height < -100) {
      $height = -100;
    }

    for ($cx = -12; $cx <= 12; ++$cx) {
      for ($cz = -12; $cz <= 12; ++$cz) {
        $x = $chunkX + $cx;
        $z = $chunkZ + $cz;
        if (pow($x, 2) + pow($z, 2) > 4096 && $this->islandNoise->getNoise2D($x, $z) < -0.8999999761581421) { // 0.9f / 1.0
          $xx = 1 - ($cx << 1);
          $zz = 1 - ($cz << 1);
          $height2 = (float) (100 - sqrt(pow($xx, 2) + pow($zz, 2)) * ((abs($x) * 3439 + abs($z) * 147) % 13 + 9));
          if ($height2 > 80) {
            $height2 = 80;
          }
          if ($height2 < -100) {
            $height2 = -100;
          }
          if ($height2 > $height) {
            $height = $height2;
          }
        }
      }
    }

    return $height;
  }

  public static function spawnPlatform(Level $level): void{
    $pos = self::getSpawn();
    $x = $pos->getFloorX();
    $y = $pos->getFloorY() - 1;
    $z = $pos->getFloorZ();
    for($xx = $x - 2; $xx < $x + 3; $xx++){
      for($zz = $z - 2; $zz < $z + 3; $zz++) {
        $level->setBlockIdAt($xx, $y - 1, $zz, Block::OBSIDIAN);
        for($yy = $y; $yy < $y + 4; $yy++){
          $level->setBlockIdAt($xx, $yy, $zz, Block::AIR);
        }
      }
    }
  }

  public static function getSpawn(): Vector3{
    return new Vector3(-35, 59, -80);
  }
}
