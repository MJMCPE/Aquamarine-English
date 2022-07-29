<?php

/*
 *      ___                                          _
 *    /   | ____ ___  ______ _____ ___  ____ ______(_)___  ___
 *   / /| |/ __ `/ / / / __ `/ __ `__ \/ __ `/ ___/ / __ \/ _ \
 *  / ___ / /_/ / /_/ / /_/ / / / / / / /_/ / /  / / / / /  __/
 * /_/  |_\__, /\__,_/\__,_/_/ /_/ /_/\__,_/_/  /_/_/ /_/\___/
 *          /_/
 *
 * Author - MaruselPlay
 * VK - https://vk.com/maruselplay
 *
 *
 */

namespace pocketmine\level\generator\normal;

use pocketmine\block\Block;
use pocketmine\block\CoalOre;
use pocketmine\block\DiamondOre;
use pocketmine\block\Dirt;
use pocketmine\block\GoldOre;
use pocketmine\block\Gravel;
use pocketmine\block\IronOre;
use pocketmine\block\LapisOre;
use pocketmine\block\RedstoneOre;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\biome\Biome;
use pocketmine\level\generator\normal\noise\NoiseGeneratorOctaves;
use pocketmine\level\generator\normal\populator\BedrockPopulator;
use pocketmine\level\generator\normal\populator\GroundCoverPopulator;
use pocketmine\level\generator\normal\populator\CavePopulator;
use pocketmine\level\generator\biome\BiomeSelector;
use pocketmine\level\generator\Generator;
use pocketmine\level\generator\normal\math\MathHelper;
use pocketmine\level\generator\noise\Simplex;
use pocketmine\level\generator\object\OreType;
use pocketmine\level\generator\populator\GroundCover;
use pocketmine\level\generator\populator\Ore;
use pocketmine\level\generator\populator\Populator;
use pocketmine\level\Level;
use pocketmine\math\Vector3 as Vector3;
use pocketmine\utils\Random;

class Normal extends Generator{

	/** @var Populator[] */
	private $populators = [];
	/** @var ChunkManager */
	private $level;
	/** @var Random */
	private $random;
	private $bedrockDepth = 5;

	/** @var Populator[] */
	private $generationPopulators = [];
	/** @var Simplex */
	private $noiseBase;

	/** @var BiomeSelector */
	private $selector;


	/** @var Simplex */
	private $noiseSeaFloor;
	/** @var Simplex */
	private $noiseLand;
	/** @var Simplex */
	private $noiseMountains;
	/** @var Simplex */
	private $noiseBaseGround;
	/** @var Simplex */
	private $noiseRiver;

	private $heightOffset;
	private $depthRegion = [];
	private $mainNoiseRegion = [];
	private $minLimitRegion = [];
	private $maxLimitRegion = [];
	private $heightMap = [];
	protected static $BIOME_WEIGHTS = [];

	private $minLimitPerlinNoise = null;
	private $maxLimitPerlinNoise = null;
	private $mainPerlinNoise = null;
	private $surfaceNoise = null;

	private $seaHeight = 62;
	private $seaFloorHeight = 48;
	private $beathStartHeight = 60;
	private $beathStopHeight = 64;
	private $seaFloorGenerateRange = 5;
	private $landHeightRange = 18; // 36 / 2
	private $mountainHeight = 13; // 26 / 2
	private $basegroundHeight = 3;

	private static $GAUSSIAN_KERNEL = null;
	private static $SMOOTH_SIZE = 2;

	public function __construct(array $options = []){
		if(self::$GAUSSIAN_KERNEL === null){
			self::generateKernel();
		}
	}

	private static function generateKernel(){
		self::$GAUSSIAN_KERNEL = [];

		$bellSize = 1 / self::$SMOOTH_SIZE;
		$bellHeight = 2 * self::$SMOOTH_SIZE;

		for($sx = -self::$SMOOTH_SIZE; $sx <= self::$SMOOTH_SIZE; ++$sx){
			self::$GAUSSIAN_KERNEL[$sx + self::$SMOOTH_SIZE] = [];

			for($sz = -self::$SMOOTH_SIZE; $sz <= self::$SMOOTH_SIZE; ++$sz){
				$bx = $bellSize * $sx;
				$bz = $bellSize * $sz;
				self::$GAUSSIAN_KERNEL[$sx + self::$SMOOTH_SIZE][$sz + self::$SMOOTH_SIZE] = $bellHeight * exp(-($bx * $bx + $bz * $bz) / 2);
			}
		}
	}

	public function getName(){
		return "normal";
	}

	public function getSettings(){
		return [];
	}

	public function pickBiome($x, $z){
		$hash = $x * 2345803 ^ $z * 9236449 ^ $this->level->getSeed();
		$hash *= $hash + 223;
		$xNoise = $hash >> 20 & 3;
		$zNoise = $hash >> 22 & 3;
		if ($xNoise == 3) {
			$xNoise = 1;
		}
		if($zNoise == 3) {
			$zNoise = 1;
		}

		return $this->selector->pickBiome($x + $xNoise - 1, $z + $zNoise - 1);
	}

	public $max = 0;
	public $min = 0;

	public function init(ChunkManager $level, Random $random){

			$this->level = $level;
		$this->random = $random;
		$this->random->setSeed($this->level->getSeed());
		$this->noiseSeaFloor = new Simplex($this->random, 1, 1 / 8, 1 / 64);
		$this->noiseLand = new Simplex($this->random, 2, 1 / 8, 1 / 512);
		$this->noiseMountains = new Simplex($this->random, 4, 1, 1 / 500);
		$this->noiseBaseGround = new Simplex($this->random, 4, 1 / 4, 1 / 64);
		$this->noiseRiver = new Simplex($this->random, 2, 1, 1 / 512);
		$this->random->setSeed($this->level->getSeed());
		//$this->selector = new BiomeSelector($this->random, Biome::getBiome(Biome::OCEAN));
		for ($i = -2; $i <= 2; ++$i) {
				for ($j = -2; $j <= 2; ++$j) {
						self::$BIOME_WEIGHTS[$i + 2 + ($j + 2) * 5] = ((float)(10.0 / sqrt((float)($i * $i + $j * $j) + 0.2)));
				}
		}

		$this->heightOffset = $random->nextRange(-5, 3);

		$this->minLimitPerlinNoise = new NoiseGeneratorOctaves($this->random, 16);

		$this->maxLimitPerlinNoise = new NoiseGeneratorOctaves($this->random, 16);

		$this->mainPerlinNoise = new NoiseGeneratorOctaves($this->random, 8);

		//$this->surfaceNoise = new PerlinNoiseGenerator($this->random, 4);

		$this->scaleNoise = new NoiseGeneratorOctaves($this->random, 16);

		$this->depthNoise = new NoiseGeneratorOctaves($this->random, 20);


		$this->selector = new BiomeSelector($this->random);

		$this->localSeed1 = $this->random->nextSignedFloat();

		$this->localSeed2 = $this->random->nextSignedFloat();


		//$this->selector->addBiome(Biome::getBiome(Biome::BEACH));

		//$this->selector->recalculate();

		$cover = new GroundCoverPopulator();
		$this->generationPopulators[] = $cover;

		$bedrock = new BedrockPopulator();
		$this->generationPopulators[] = $bedrock;

		$caves = new CavePopulator();
		$this->generationPopulators[] = $caves;

		$ores = new Ore();
		$ores->setOreTypes([
				new OreType(Block::get(Block::COAL_ORE), 20, 17, 0, 128),
				new OreType(Block::get(Block::IRON_ORE), 20, 9, 0, 64),
				new OreType(Block::get(Block::REDSTONE_ORE), 8, 8, 0, 16),
				new OreType(Block::get(Block::LAPIS_ORE), 1, 7, 0, 16),
				new OreType(Block::get(Block::GOLD_ORE), 2, 9, 0, 32),
				new OreType(Block::get(Block::DIAMOND_ORE), 1, 8, 0, 16),
				new OreType(Block::get(Block::DIRT), 10, 33, 0, 128),
				new OreType(Block::get(Block::GRAVEL), 8, 33, 0, 128),
				new OreType(Block::get(Block::STONE, 1), 10, 33, 0, 80),
				new OreType(Block::get(Block::STONE, 3), 10, 33, 0, 80),
				new OreType(Block::get(Block::STONE, 5), 10, 33, 0, 80)
		]);
		$this->populators[] = $ores;
	}

	public function generateChunk($chunkX, $chunkZ){
		$this->random->setSeed(0xdeadbeef ^ ($chunkX << 8) ^ $chunkZ ^ $this->level->getSeed());

		$noise = Generator::getFastNoise3D($this->noiseBaseGround, 16, 128, 16, 4, 8, 4, $chunkX * 16, 0, $chunkZ * 16);

		$chunk = $this->level->getChunk($chunkX, $chunkZ);

		$biomeCache = [];

		for($x = 0; $x < 16; ++$x){
			for($z = 0; $z < 16; ++$z){
				$minSum = 0;
				$maxSum = 0;
				$weightSum = 0;

				$biome = $this->pickBiome($chunkX * 16 + $x, $chunkZ * 16 + $z);
				$chunk->setBiomeId($x, $z, $biome->getId());

				for($sx = -self::$SMOOTH_SIZE; $sx <= self::$SMOOTH_SIZE; ++$sx){
					for($sz = -self::$SMOOTH_SIZE; $sz <= self::$SMOOTH_SIZE; ++$sz){

						$weight = self::$GAUSSIAN_KERNEL[$sx + self::$SMOOTH_SIZE][$sz + self::$SMOOTH_SIZE];

						if($sx === 0 and $sz === 0){
							$adjacent = $biome;
						}else{
							$index = Level::chunkHash($chunkX * 16 + $x + $sx, $chunkZ * 16 + $z + $sz);
							if(isset($biomeCache[$index])){
								$adjacent = $biomeCache[$index];
							}else{
								$biomeCache[$index] = $adjacent = $this->pickBiome($chunkX * 16 + $x + $sx, $chunkZ * 16 + $z + $sz);
							}
						}

						$minSum += ($adjacent->getMinElevation() - 1) * $weight;
						$maxSum += $adjacent->getMaxElevation() * $weight;

						$weightSum += $weight;
					}
				}

				$minSum /= $weightSum;
				$maxSum /= $weightSum;

				$solidLand = false;
				for($y = 127; $y >= 0; --$y){
					if($y === 0){
						$chunk->setBlockId($x, $y, $z, Block::BEDROCK);
						continue;
					}

					// A noiseAdjustment of 1 will guarantee ground, a noiseAdjustment of -1 will guarantee air.
					//$effHeight = min($y - $smoothHeight - $minSum,
					$noiseAdjustment = 2 * (($maxSum - $y) / ($maxSum - $minSum)) - 1;


					// To generate caves, we bring the noiseAdjustment down away from 1.
					$caveLevel = $minSum - 10;
					$distAboveCaveLevel = max(0, $y - $caveLevel); // must be positive

					$noiseAdjustment = min($noiseAdjustment, 0.4 + ($distAboveCaveLevel / 10));
					$noiseValue = $noise[$x][$z][$y] + $noiseAdjustment;
					if($noiseValue > 0){
						$chunk->setBlockId($x, $y, $z, Block::STONE);
						$solidLand = true;
					}elseif($y <= $this->seaHeight && $solidLand == false){
						$chunk->setBlockId($x, $y, $z, Block::STILL_WATER);
					}
				}
			}
		}

		foreach($this->generationPopulators as $populator){
			$populator->populate($this->level, $chunkX, $chunkZ, $this->random);
		}
	}

	/*public function generateChunk($chunkX, $chunkZ)
	{
			$baseX = $chunkX << 4;
			$baseZ = $chunkZ << 4;
			$this->random->setSeed(0xdeadbeef ^ ($chunkX << 8) ^ $chunkZ ^ $this->level->getSeed());

			$chunk = $this->level->getChunk($chunkX, $chunkZ);

			//generate base noise values
			$depthRegion = $this->depthNoise->generateNoiseOctaves8($this->depthRegion, $chunkX * 4, $chunkZ * 4, 5, 5, 200.0, 200.0, 0.5);

			$this->depthRegion = $depthRegion;

			$mainNoiseRegion = $this->mainPerlinNoise->generateNoiseOctaves($this->mainNoiseRegion, $chunkX * 4, 0, $chunkZ * 4, 5, 33, 5, 684.412 / 60, 684.412 / 160, 684.412 / 60);

			$this->mainNoiseRegion = $mainNoiseRegion;

			$minLimitRegion = $this->minLimitPerlinNoise->generateNoiseOctaves($this->minLimitRegion, $chunkX * 4, 0, $chunkZ * 4, 5, 33, 5, 684.412, 684.412, 684.412);

			$this->minLimitRegion = $minLimitRegion;

			$maxLimitRegion = $this->maxLimitPerlinNoise->generateNoiseOctaves($this->maxLimitRegion, $chunkX * 4, 0, $chunkZ * 4, 5, 33, 5, 684.412, 684.412, 684.412);

			$this->maxLimitRegion = $maxLimitRegion;

			$heightMap = $this->heightMap;

			//generate heightmap and smooth biome heights
			$horizCounter = 0;
			$vertCounter = 0;
			for ($xSeg = 0; $xSeg < 5; ++$xSeg) {
					for ($zSeg = 0; $zSeg < 5; ++$zSeg) {

							$heightVariationSum = 0.0;
							$baseHeightSum = 0.0;
							$biomeWeightSum = 0.0;

							$biome = $this->selector->pickBiome($baseX + ($xSeg * 4), $baseZ + ($zSeg * 4));

							for ($xSmooth = -2; $xSmooth <= 2; ++$xSmooth) {
									for ($zSmooth = -2; $zSmooth <= 2; ++$zSmooth) {

											$biome1 = $this->selector->pickBiome($baseX + ($xSeg * 4) + $xSmooth, $baseZ + ($zSeg * 4) + $zSmooth);

											$baseHeight = $biome1->getBaseHeight();
											$heightVariation = $biome1->getHeightVariation();

											$scaledWeight = self::$BIOME_WEIGHTS[$xSmooth + 2 + ($zSmooth + 2) * 5] / ($baseHeight + 2.0);

											if ($biome1->getBaseHeight() > $biome->getBaseHeight()) {
													$scaledWeight /= 2.0;
											}

											$heightVariationSum += $heightVariation * $scaledWeight;
											$baseHeightSum += $baseHeight * $scaledWeight;
											$biomeWeightSum += $scaledWeight;

									}
							}

							$heightVariationSum = $heightVariationSum / $biomeWeightSum;
							$baseHeightSum = $baseHeightSum / $biomeWeightSum;
							$heightVariationSum = $heightVariationSum * 0.9 + 0.1;
							$baseHeightSum = ($baseHeightSum * 4.0 - 1.0) / 8.0;
							$depthNoise = $depthRegion[$vertCounter] / 8000.0;

							if ($depthNoise < 0.0) {
									$depthNoise = -$depthNoise * 0.3;
							}

							$depthNoise = $depthNoise * 3.0 - 2.0;

							if ($depthNoise < 0.0) {
									$depthNoise = $depthNoise / 2.0;

									if ($depthNoise < -1.0) {
											$depthNoise = -1.0;
									}

									$depthNoise = $depthNoise / 1.4;
									$depthNoise = $depthNoise / 2.0;
							} else {
									if ($depthNoise > 1.0) {
											$depthNoise = 1.0;
									}

									$depthNoise = $depthNoise / 8.0;
							}


							++$vertCounter;

							$baseHeightClone = $baseHeightSum;
							$heightVariationClone = $heightVariationSum;
							$baseHeightClone = $baseHeightClone + $depthNoise * 0.2;
							$baseHeightClone = $baseHeightClone * 8.5 / 8.0;
							$baseHeightFactor = 8.5 + $baseHeightClone * 4.0;

							for ($ySeg = 0; $ySeg < 33; ++$ySeg) {
									$baseScale = ((float)$ySeg - $baseHeightFactor) * 12.0 * 128.0 / 256.0 / $heightVariationClone;

									if ($baseScale < 0.0) {
											$baseScale *= 4.0;
									}

									$minScaled = $minLimitRegion[$horizCounter] / 512.0;
									$maxScaled = $maxLimitRegion[$horizCounter] / 512.0;
									$noiseScaled = ($mainNoiseRegion[$horizCounter] / 10.0 + 1.0) / 2.0;
									$clamp = MathHelper::denormalizeClamp($minScaled, $maxScaled, $noiseScaled) - $baseScale;

									if ($ySeg > 29) {
											$yScaled = ((float)($ySeg - 29) / 3.0);
											$clamp = $clamp * (1.0 - $yScaled) + -10.0 * $yScaled;
									}

									$heightMap[$horizCounter] = $clamp;

									++$horizCounter;
							}
					}
			}

			//place blocks
			for ($xSeg = 0; $xSeg < 4; ++$xSeg) {

					$xScale = $xSeg * 5;
					$xScaleEnd = ($xSeg + 1) * 5;

					for ($zSeg = 0; $zSeg < 4; ++$zSeg) {
							$zScale1 = ($xScale + $zSeg) * 33;
							$zScaleEnd1 = ($xScale + $zSeg + 1) * 33;
							$zScale2 = ($xScaleEnd + $zSeg) * 33;
							$zScaleEnd2 = ($xScaleEnd + $zSeg + 1) * 33;

							for ($ySeg = 0; $ySeg < 32; ++$ySeg) {
									$height1 = $heightMap[$zScale1 + $ySeg];
									$height2 = $heightMap[$zScaleEnd1 + $ySeg];
									$height3 = $heightMap[$zScale2 + $ySeg];
									$height4 = $heightMap[$zScaleEnd2 + $ySeg];
									$height5 = ($heightMap[$zScale1 + $ySeg + 1] - $height1) * 0.125;
									$height6 = ($heightMap[$zScaleEnd1 + $ySeg + 1] - $height2) * 0.125;
									$height7 = ($heightMap[$zScale2 + $ySeg + 1] - $height3) * 0.125;
									$height8 = ($heightMap[$zScaleEnd2 + $ySeg + 1] - $height4) * 0.125;

									for ($yIn = 0; $yIn < 8; ++$yIn) {

											$baseIncr = $height1;
											$baseIncr2 = $height2;
											$scaleY = ($height3 - $height1) * 0.25;
											$scaleY2 = ($height4 - $height2) * 0.25;

											for ($zIn = 0; $zIn < 4; ++$zIn) {

													$scaleZ = ($baseIncr2 - $baseIncr) * 0.25;
													$scaleZ2 = $baseIncr - $scaleZ;

													for ($xIn = 0; $xIn < 4; ++$xIn) {
															if (($scaleZ2 += $scaleZ) > 0.0) {
																	$chunk->setBlockId($xSeg * 4 + $zIn, $ySeg * 8 + $yIn, $zSeg * 4 + $xIn, Block::STONE);
															} elseif ($ySeg * 8 + $yIn <= $this->seaHeight) {
																	$chunk->setBlockId($xSeg * 4 + $zIn, $ySeg * 8 + $yIn, $zSeg * 4 + $xIn, Block::STILL_WATER);
															}
													}

													$baseIncr += $scaleY;
													$baseIncr2 += $scaleY2;
											}

											$height1 += $height5;
											$height2 += $height6;
											$height3 += $height7;
											$height4 += $height8;
									}
							}
					}
			}


			for ($x = 0; $x < 16; $x++) {
					for ($z = 0; $z < 16; $z++) {
							$biome = $this->selector->pickBiome($baseX | $x, $baseZ | $z);
							$chunk->setBiomeId($x, $z, $biome->getId());
					}
			}

//        // DEBUG
//        $this->cavePop->populate($this->level, $chunkX, $chunkZ, $this->random, $chunk);
//        $this->ravinePop->populate($this->level, $chunkX, $chunkZ, $this->random, $chunk);
//
			//populate chunk
			foreach($this->generationPopulators as $populator){
				$populator->populate($this->level, $chunkX, $chunkZ, $this->random);
			}
	}*/

	public function populateChunk($chunkX, $chunkZ){
		$this->random->setSeed(0xdeadbeef ^ ($chunkX << 8) ^ $chunkZ ^ $this->level->getSeed());
		foreach($this->populators as $populator){
			$populator->populate($this->level, $chunkX, $chunkZ, $this->random);
		}

		$chunk = $this->level->getChunk($chunkX, $chunkZ);
		$biome = Biome::getBiome($chunk->getBiomeId(7, 7));
		$biome->populateChunk($this->level, $chunkX, $chunkZ, $this->random);
	}

	public function getSpawn(){
		return new Vector3(127.5, $this->level->getMaxY(), 127.5);
	}

}
