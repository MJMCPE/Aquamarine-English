<?php

/*
 *
 *  _____   _____   __   _   _   _____  __    __  _____
 * /  ___| | ____| |  \ | | | | /  ___/ \ \  / / /  ___/
 * | |     | |__   |   \| | | | | |___   \ \/ /  | |___
 * | |  _  |  __|  | |\   | | | \___  \   \  /   \___  \
 * | |_| | | |___  | | \  | | |  ___| |   / /     ___| |
 * \_____/ |_____| |_|  \_| |_| /_____/  /_/     /_____/
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author iTX Technologies
 * @link https://itxtech.org
 *
 */

namespace pocketmine\level\generator\object;

use pocketmine\block\Block;
use pocketmine\block\Leaves2;
use pocketmine\block\Wood2;
use pocketmine\level\ChunkManager;
use pocketmine\utils\Random;

class AcaciaTree extends Tree {
	/**
	 * AcaciaTree constructor.
	 */
	public function __construct(){
		$this->trunkBlock = Block::WOOD2;
		$this->leafBlock = Block::LEAVES2;
		$this->leafType = Leaves2::ACACIA;
		$this->type = Wood2::ACACIA;
		$this->treeHeight = 8;
	}

	public function placeObject(ChunkManager $level, $source_x, $source_y, $source_z, Random $random){
		$this->treeHeight = $random->nextBoundedInt(3) + 4;
		$d = ($random->nextFloat() * M_PI * 2.0); // random direction
		$dx = (int) (cos($d) + 1.5) - 1;
		$dz = (int) (sin($d) + 1.5) - 1;
		if(abs($dx) > 0 && abs($dz) > 0){ // reduce possible directions to NESW
			if($random->nextBoolean()){
				$dx = 0;
			}else{
				$dz = 0;
			}
		}
		$twist_height = $this->treeHeight - 1 - $random->nextBoundedInt(4);
		$twist_count = $random->nextBoundedInt(3) + 1;
		$center_x = $source_x;
		$center_z = $source_z;
		$trunk_top_y = 0;
		// generates the trunk
		for($y = 0; $y < $this->treeHeight; ++$y){

			// trunk twists
			if($twist_count > 0 && $y >= $twist_height){
				$center_x += $dx;
				$center_z += $dz;
				--$twist_count;
			}

			$material = $level->getBlockIdAt($center_x, $source_y + $y, $center_z);
			if($material === Block::AIR || $material === Block::LEAVES){
				$trunk_top_y = $source_y + $y;
				//$this->transaction->addBlockAt($center_x, $source_y + $y, $center_z, $this->log_type);
				$level->setBlockIdAt($center_x, $source_y + $y, $center_z, $this->trunkBlock);
				$level->setBlockDataAt($center_x, $source_y + $y, $center_z, $this->type);
			}
		}

		// generates leaves
		for($x = -3; $x <= 3; ++$x){
			$abs_x = abs($x);
			for($z = -3; $z <= 3; ++$z){
				$abs_z = abs($z);
				if($abs_x < 3 || $abs_z < 3){
					$this->setLeaves($center_x + $x, $trunk_top_y, $center_z + $z, $level);
				}
				if($abs_x < 2 && $abs_z < 2){
					$this->setLeaves($center_x + $x, $trunk_top_y + 1, $center_z + $z, $level);
				}
				if(($abs_x === 2 && $abs_z === 0) || ($abs_x === 0 && $abs_z === 2)){
					$this->setLeaves($center_x + $x, $trunk_top_y + 1, $center_z + $z, $level);
				}
			}
		}

		// try to choose a different direction for second branching and canopy
		$d = $random->nextFloat() * M_PI * 2.0;
		$dx_b = (int) (cos($d) + 1.5) - 1;
		$dz_b = (int) (sin($d) + 1.5) - 1;
		if(abs($dx_b) > 0 && abs($dz_b) > 0){
			if($random->nextBoolean()){
				$dx_b = 0;
			}else{
				$dz_b = 0;
			}
		}
		if($dx !== $dx_b || $dz !== $dz_b){
			$center_x = $source_x;
			$center_z = $source_z;
			$branch_height = $twist_height - 1 - $random->nextBoundedInt(2);
			$twist_count = $random->nextBoundedInt(3) + 1;
			$trunk_top_y = 0;

			// generates the trunk
			for($y = $branch_height + 1; $y < $this->treeHeight; ++$y){
				if($twist_count > 0){
					$center_x += $dx_b;
					$center_z += $dz_b;
					$material = $level->getBlockIdAt($center_x, $source_y + $y, $center_z);
					if($material === Block::AIR || $material === Block::LEAVES){
						$trunk_top_y = $source_y + $y;
						//$this->transaction->addBlockAt($center_x, $source_y + $y, $center_z, $this->log_type);
						$level->setBlockIdAt($center_x, $source_y + $y, $center_z, $this->trunkBlock);
						$level->setBlockDataAt($center_x, $source_y + $y, $center_z, $this->type);
					}
					--$twist_count;
				}
			}

			// generates the leaves
			if($trunk_top_y > 0){
				for($x = -2; $x <= 2; ++$x){
					for($z = -2; $z <= 2; ++$z){
						if(abs($x) < 2 || abs($z) < 2){
							$this->setLeaves($center_x + $x, $trunk_top_y, $center_z + $z, $level);
						}
					}
				}
				for($x = -1; $x <= 1; ++$x){
					for($z = -1; $z <= 1; ++$z){
						$this->setLeaves($center_x + $x, $trunk_top_y + 1, $center_z + $z, $level);
					}
				}
			}
		}

		$level->setBlockIdAt($source_x, $source_y - 1, $source_z, Block::DIRT);
		return true;
	}

	private function setLeaves(int $x, int $y, int $z, ChunkManager $level){
		if($level->getBlockIdAt($x, $y, $z) === Block::AIR){
			//$this->transaction->addBlockAt($x, $y, $z, $this->leaves_type);
			$level->setBlockIdAt($x, $y, $z, $this->leafBlock);
			$level->setBlockDataAt($x, $y, $z, $this->type);
		}
	}
}
