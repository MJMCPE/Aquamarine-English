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

namespace pocketmine\level\generator\biome;

use pocketmine\level\generator\noise\Simplex;
use pocketmine\utils\Random;

class BiomeSelector{

	/** @var Biome */
	private $fallback;

	/** @var Simplex */
	private Simplex $temperature;
	/** @var Simplex */
	private Simplex $rainfall;
	private Simplex $river;
	private Simplex $ocean;
	private Simplex $hills;

	/** @var Biome[] */
	private $biomes = [];

	private $map = [];

	private $lookup;

	public function __construct(Random $random){
		//$this->fallback = $fallback;
		//$this->lookup = $lookup;
		/*$this->temperature = new Simplex($random, 2, 1 / 16, 1 / 8192);
		$this->rainfall = new Simplex($random, 2, 1 / 16, 1 / 8192);
		$this->ocean = new Simplex($random, 6, 1 / 2, 1 / 4096);
		$this->hills = new Simplex($random, 6, 1 / 2, 1 / 4096);
		$this->river = new Simplex($random, 6, 1 / 2, 1 / 4096);*/
		$this->temperature = new Simplex($random, 2, 1 / 8, 1 / 2048);
		$this->rainfall = new Simplex($random, 2, 1 / 8, 1 / 2048);
		$this->river = new Simplex($random, 6, 2 / 4, 1 / 1024);
		$this->ocean = new Simplex($random, 6, 2 / 4, 1 / 2048);
		$this->hills = new Simplex($random, 2, 2 / 4, 1 / 2048);
	}

	public function getOcean($x, $z) {
			return $this->ocean->noise2D($x, $z, true);
	}

	public function getHills($x, $z) {
			return $this->hills->noise2D($x, $z, true);
	}

	public function getRiver($x, $z) {
			return $this->river->noise2D($x, $z, true);
	}

	public function addBiome(Biome $biome){
		$this->biomes[$biome->getId()] = $biome;
	}

	public function getTemperature($x, $z){
		return ($this->temperature->noise2D($x, $z, true) + 1) / 2;
	}

	public function getRainfall($x, $z){
		return ($this->rainfall->noise2D($x, $z, true) + 1) / 2;
	}

	/**
	 * @param $x
	 * @param $z
	 *
	 * @return Biome
	 */
	public function pickBiome($x, $z){
		$noiseOcean = $this->ocean->noise2D($x, $z, true);
		$noiseRiver = $this->river->noise2D($x, $z, true);
		$temperature = $this->temperature->noise2D($x, $z, true);
		$rainfall = $this->rainfall->noise2D($x, $z, true);
		$hills = $this->hills->noise2D($x, $z, true);

		$biome = Biome::PLAINS;

		if ($noiseOcean < -0.16) {
				if ($noiseOcean < -0.70) {
						if ($noiseOcean < -0.745) {
								$biome = Biome::MUSHROOM_ISLAND;
						} else {
								$biome = Biome::MUSHROOM_ISLAND_SHORE;
						}
				} else {
						if ($rainfall < 0.0) {
								$biome = Biome::OCEAN;
                } elseif ($temperature < 0) {
                    $biome = Biome::FROZEN_OCEAN;
						} else {
								$biome = Biome::DEEP_OCEAN;
						}
				}
		} elseif (abs($noiseRiver) < 0.04) {
				if ($temperature < -0.3) {
						$biome = Biome::FROZEN_RIVER;
				} else {
						$biome = Biome::RIVER;
				}
		} else {
				if ($temperature < -0.379) {
						//freezing
						if ($noiseOcean < -0.12) {
								$biome = Biome::COLD_BEACH;
						} elseif ($rainfall < 0) {
								if ($hills < -0.1) {
										$biome = Biome::COLD_TAIGA;
								} elseif ($hills < 0.2) {
										$biome = Biome::COLD_TAIGA_HILLS;
								} else {
										$biome = Biome::COLD_TAIGA_M;
								}
						} else {
								if ($hills < 0.7) {
										$biome = Biome::ICE_PLAINS;
								} else {
										$biome = Biome::ICE_PLAINS_SPIKES;
								}
						}
				} elseif ($noiseOcean < -0.12) {
						if ($noiseOcean < -0.1 && $hills > 0.5) {
								$biome = Biome::STONE_BEACH;
						} else {
								$biome = Biome::BEACH;
						}
				} elseif ($temperature < 0) {
						//cold
						if ($hills < -0.4) {
								if ($rainfall < -0.5) {
										$biome = Biome::EXTREME_HILLS_M;
								} elseif ($rainfall > 0.5) {
										$biome = Biome::EXTREME_HILLS_PLUS_M;
								} elseif ($rainfall < 0) {
										$biome = Biome::EXTREME_HILLS;
								} else {
										$biome = Biome::EXTREME_HILLS_PLUS;
								}
						} else {
								if ($rainfall < -0.25) {
										if ($hills > 0.5) {
												$biome = Biome::MEGA_TAIGA_HILLS;
										} else {
												$biome = Biome::MEGA_TAIGA;
										}
								} elseif ($hills > 0.5) {
										$biome = Biome::TAIGA_HILLS;
								} elseif ($rainfall > 0.35) {
										$biome = Biome::MEGA_SPRUCE_TAIGA;
								} elseif ($rainfall < 0.2) {
										$biome = Biome::TAIGA;
								} else {
										$biome = Biome::TAIGA_M;
								}
						}
				} elseif ($temperature < 0.5) {
						//normal
						if ($temperature < 0.25) {
								if ($rainfall < 0) {
										if ($noiseOcean < 0) {
												$biome = Biome::SUNFLOWER_PLAINS;
										} else {
												$biome = Biome::PLAINS;
										}
								} elseif ($rainfall < 0.25) {
										if ($hills < 0.2) {
												$biome = Biome::FOREST_HILLS;
										} elseif ($noiseOcean < 0) {
												$biome = Biome::FLOWER_FOREST;
										} else {
												$biome = Biome::FOREST;
										}
								} else {
										if ($noiseOcean < 0) {
												if ($hills > 0.15) {
														$biome = Biome::BIRCH_FOREST_HILLS_M;
												} else {
														$biome = Biome::BIRCH_FOREST_M;
												}
										} else {
												if ($hills > 0.4) {
														$biome = Biome::BIRCH_FOREST_HILLS;
												} else {
														$biome = Biome::BIRCH_FOREST;
												}
										}
								}
						} else {
								if ($rainfall < -0.2) {
										if ($noiseOcean < 0) {
												$biome = Biome::SWAMPLAND_M;
										} else {
												$biome = Biome::SWAMP;
										}
								} elseif ($rainfall > 0.1) {
										if ($noiseOcean < 0.155) {
												if ($hills < -0.5) {
														$biome = Biome::JUNGLE_HILLS;
												} elseif ($rainfall < 0.15) {
														$biome = Biome::JUNGLE_EDGE;
												} elseif ($noiseOcean < 0.1) {
														if ($rainfall < 0.16) {
																$biome = Biome::JUNGLE_EDGE_M;
														} else {
																$biome = Biome::JUNGLE_M;
														}
												} else {
														$biome = Biome::JUNGLE;
												}
										}
								} else {
										if ($noiseOcean < 0) {
												$biome = Biome::ROOFED_FOREST_M;
										} else {
												$biome = Biome::ROOFED_FOREST;
										}
								}
						}
				} else {
						//hot
						if ($rainfall < 0) {
								if ($noiseOcean < 0) {
										$biome = Biome::DESERT_M;
								} elseif ($hills < 0) {
										$biome = Biome::DESERT_HILLS;
								} else {
										$biome = Biome::DESERT;
								}
						} elseif ($rainfall > 0.4) {
								if ($noiseOcean < 0.155) {
										if ($hills < 0) {
												$biome = Biome::SAVANNA_PLATEAU_M;
										} else {
												$biome = Biome::SAVANNA_M;
										}
								} else {
										if ($hills < 0.32) {
												$biome = Biome::SAVANNA_PLATEAU;
										} else {
												$biome = Biome::SAVANNA;
										}
								}
						} else {
								if ($noiseOcean < 0) {
										if ($hills < 0) {
												$biome = Biome::MESA_PLATEAU_F;
										} else {
												$biome = Biome::MESA_PLATEAU_F_M;
										}
								} elseif ($hills < 0) {
										if ($noiseOcean < 0.2) {
												$biome = Biome::MESA_PLATEAU_M;
										} else {
												$biome = Biome::MESA_PLATEAU;
										}
								} else {
										if ($noiseOcean < 0.1) {
												$biome = Biome::MESA_BRYCE;
										} else {
												$biome = Biome::MESA;
										}
								}
						}
				}
		}

		$biome = Biome::getBiome($biome);
		return $biome;
	}
}
