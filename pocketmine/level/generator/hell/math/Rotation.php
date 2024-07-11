<?php

namespace pocketmine\level\generator\hell\math;

use pocketmine\block\Block;

class Rotation {

  const NONE = 0;
  const CLOCKWISE_90 = 1;
  const CLOCKWISE_180 = 2;
  const COUNTERCLOCKWISE_90 = 3;

  public static function clockwise90(int $id, int $meta): int{
      switch ($id) {
          case Block::TORCH:
          case Block::UNLIT_REDSTONE_TORCH:
          case Block::REDSTONE_TORCH:
              switch ($meta) {
                  case 1:
                      return 3;
                  case 2:
                      return 4;
                  case 3:
                      return 2;
                  case 4:
                      return 1;
                  // 5 is vertical
              }
              break;

          case Block::RAIL:
              switch ($meta) {
                  case 6:
                      return 7;
                  case 7:
                      return 8;
                  case 8:
                      return 9;
                  case 9:
                      return 6;
              }
              /* FALL-THROUGH */

          case Block::POWERED_RAIL:
          case Block::DETECTOR_RAIL:
          case Block::ACTIVATOR_RAIL:
              switch ($meta & 0x7) {
                  case 0:
                      return 1 | ($meta & ~0x7);
                  case 1:
                      return 0 | ($meta & ~0x7);
                  case 2:
                      return 5 | ($meta & ~0x7);
                  case 3:
                      return 4 | ($meta & ~0x7);
                  case 4:
                      return 2 | ($meta & ~0x7);
                  case 5:
                      return 3 | ($meta & ~0x7);
              }
              break;

          case Block::RED_SANDSTONE_STAIRS:
          case Block::OAK_WOOD_STAIRS:
          case Block::COBBLESTONE_STAIRS:
          case Block::BRICK_STAIRS:
          case Block::STONE_BRICK_STAIRS:
          case Block::NETHER_BRICKS_STAIRS:
          case Block::SANDSTONE_STAIRS:
          case Block::SPRUCE_WOOD_STAIRS:
          case Block::BIRCH_WOOD_STAIRS:
          case Block::JUNGLE_WOOD_STAIRS:
          case Block::QUARTZ_STAIRS:
          case Block::ACACIA_WOODEN_STAIRS:
          case Block::DARK_OAK_WOODEN_STAIRS:
          case Block::PURPUR_STAIRS:
              switch ($meta) {
                  case 0:
                      return 2;
                  case 1:
                      return 3;
                  case 2:
                      return 1;
                  case 3:
                      return 0;
                  case 4:
                      return 6;
                  case 5:
                      return 7;
                  case 6:
                      return 5;
                  case 7:
                      return 4;
              }
              break;

          case Block::STONE_BUTTON:
          case Block::WOODEN_BUTTON: {
              $thrown = $meta & 0x8;
              switch ($meta & ~0x8) {
                  case 2:
                      return 5 | $thrown;
                  case 3:
                      return 4 | $thrown;
                  case 4:
                      return 2 | $thrown;
                  case 5:
                      return 3 | $thrown;
                  // 0 and 1 are vertical
              }
              break;
          }

          case Block::LEVER: {
              $thrown = $meta & 0x8;
              switch ($meta & ~0x8) {
                  case 1:
                      return 3 | $thrown;
                  case 2:
                      return 4 | $thrown;
                  case 3:
                      return 2 | $thrown;
                  case 4:
                      return 1 | $thrown;
                  case 5:
                      return 6 | $thrown;
                  case 6:
                      return 5 | $thrown;
                  case 7:
                      return 0 | $thrown;
                  case 0:
                      return 7 | $thrown;
              }
              break;
          }

          case Block::WOODEN_DOOR_BLOCK:
          case Block::IRON_DOOR_BLOCK:
          case Block::SPRUCE_DOOR_BLOCK:
          case Block::BIRCH_DOOR_BLOCK:
          case Block::JUNGLE_DOOR_BLOCK:
          case Block::ACACIA_DOOR_BLOCK:
          case Block::DARK_OAK_DOOR_BLOCK:
              if (($meta & 0x8) != 0) {
                  // door top halves contain no orientation information
                  break;
              }

              /* FALL-THROUGH */

          case Block::END_PORTAL_FRAME:
          case Block::COCOA_BLOCK:
          case Block::TRIPWIRE_HOOK: {
              $extra = $meta & ~0x3;
              $withoutFlags = $meta & 0x3;
              switch ($withoutFlags) {
                  case 0:
                      return 1 | $extra;
                  case 1:
                      return 2 | $extra;
                  case 2:
                      return 3 | $extra;
                  case 3:
                      return 0 | $extra;
              }
              break;
          }
          case Block::SIGN_POST:
          case Block::STANDING_BANNER:
              return ($meta + 4) % 16;

          case Block::LADDER:
          case Block::WALL_SIGN:
          case Block::WALL_BANNER:
          case Block::CHEST:
          case Block::FURNACE:
          case Block::BURNING_FURNACE:
          case Block::ENDER_CHEST:
          case Block::TRAPPED_CHEST:
          case Block::HOPPER_BLOCK: {
              $extra = $meta & 0x8;
              $withoutFlags = $meta & ~0x8;
              switch ($withoutFlags) {
                  case 2:
                      return 5 | $extra;
                  case 3:
                      return 4 | $extra;
                  case 4:
                      return 2 | $extra;
                  case 5:
                      return 3 | $extra;
              }
              break;
          }
          case Block::DISPENSER:
          case Block::DROPPER:
          case Block::END_ROD:
              $dispPower = $meta & 0x8;
              switch ($meta & ~0x8) {
                  case 2:
                      return 5 | $dispPower;
                  case 3:
                      return 4 | $dispPower;
                  case 4:
                      return 2 | $dispPower;
                  case 5:
                      return 3 | $dispPower;
              }
              break;

          case Block::PUMPKIN:
          case Block::JACK_O_LANTERN:
              switch ($meta) {
                  case 0:
                      return 1;
                  case 1:
                      return 2;
                  case 2:
                      return 3;
                  case 3:
                      return 0;
              }
              break;

          case Block::HAY_BALE:
          case Block::LOG:
          case Block::LOG2:
          case Block::QUARTZ_BLOCK:
          case Block::PURPUR_BLOCK:
          case Block::BONE_BLOCK:
              if ($meta >= 4 && $meta <= 11) $meta ^= 0xc;
              break;

          case Block::UNPOWERED_COMPARATOR:
          case Block::POWERED_COMPARATOR:
          case Block::UNPOWERED_REPEATER:
          case Block::POWERED_REPEATER:
              $dir = $meta & 0x03;
              $delay = $meta - $dir;
              switch ($dir) {
                  case 0:
                      return 1 | $delay;
                  case 1:
                      return 2 | $delay;
                  case 2:
                      return 3 | $delay;
                  case 3:
                      return 0 | $delay;
              }
              break;

          case Block::TRAPDOOR:
          case Block::IRON_TRAPDOOR:
              $withoutOrientation = $meta & ~0x3;
              $orientation = $meta & 0x3;
              switch ($orientation) {
                  case 0:
                      return 3 | $withoutOrientation;
                  case 1:
                      return 2 | $withoutOrientation;
                  case 2:
                      return 0 | $withoutOrientation;
                  case 3:
                      return 1 | $withoutOrientation;
              }
              break;

          case Block::PISTON:
          case Block::STICKY_PISTON:
          case Block::PISTON_HEAD:
          case 137: //Block::COMMAND_BLOCK
          case 188: //Block::REPEATING_COMMAND_BLOCK
          case 189: //Block::CHAIN_COMMAND_BLOCK
              $rest = $meta & ~0x7;
              switch ($meta & 0x7) {
                  case 2:
                      return 5 | $rest;
                  case 3:
                      return 4 | $rest;
                  case 4:
                      return 2 | $rest;
                  case 5:
                      return 3 | $rest;
              }
              break;

          case Block::BROWN_MUSHROOM_BLOCK:
          case Block::RED_MUSHROOM_BLOCK:
              if ($meta >= 10) return $meta;
              return ($meta * 3) % 10;

          case Block::VINE:
              return (($meta << 1) | ($meta >> 3)) & 0xf;

          case Block::FENCE_GATE:
          case Block::FENCE_GATE_SPRUCE:
          case Block::FENCE_GATE_BIRCH:
          case Block::FENCE_GATE_JUNGLE:
          case Block::FENCE_GATE_DARK_OAK:
          case Block::FENCE_GATE_ACACIA:
              return (($meta + 1) & 0x3) | ($meta & ~0x3);

          case Block::ANVIL:
              $damage = $meta & ~0x3;
              switch ($meta & 0x3) {
                  case 0:
                      return 3 | $damage;
                  case 2:
                      return 1 | $damage;
                  case 1:
                      return 0 | $damage;
                  case 3:
                      return 2 | $damage;
              }
              break;

          case Block::BED_BLOCK:
              return $meta & ~0x3 | ($meta + 1) & 0x3;

          case Block::SKULL_BLOCK:
          case Block::PURPLE_GLAZED_TERRACOTTA:
          case Block::WHITE_GLAZED_TERRACOTTA:
          case Block::ORANGE_GLAZED_TERRACOTTA:
          case Block::MAGENTA_GLAZED_TERRACOTTA:
          case Block::LIGHT_BLUE_GLAZED_TERRACOTTA:
          case Block::YELLOW_GLAZED_TERRACOTTA:
          case Block::LIME_GLAZED_TERRACOTTA:
          case Block::PINK_GLAZED_TERRACOTTA:
          case Block::GRAY_GLAZED_TERRACOTTA:
          case Block::SILVER_GLAZED_TERRACOTTA:
          case Block::CYAN_GLAZED_TERRACOTTA:
          case Block::BLUE_GLAZED_TERRACOTTA:
          case Block::BROWN_GLAZED_TERRACOTTA:
          case Block::GREEN_GLAZED_TERRACOTTA:
          case Block::RED_GLAZED_TERRACOTTA:
          case Block::BLACK_GLAZED_TERRACOTTA:
          case Block::OBSERVER:
              switch ($meta) {
                  case 2:
                      return 5;
                  case 3:
                      return 4;
                  case 4:
                      return 2;
                  case 5:
                      return 3;
              }
              break;

          case Block::NETHER_PORTAL:
              return ($meta + 1) & 0x1;

          case Block::ITEM_FRAME_BLOCK:
              switch ($meta) {
                  case 0:
                      return 2;
                  case 1:
                      return 3;
                  case 2:
                      return 1;
                  case 3:
                      return 0;
              }
              break;

      }

      return $meta;
  }

  public static function counterclockwise90(int $id, int $meta): int{
      switch ($id) {
          case Block::TORCH:
          case Block::UNLIT_REDSTONE_TORCH:
          case Block::REDSTONE_TORCH:
              switch ($meta) {
                  case 3:
                      return 1;
                  case 4:
                      return 2;
                  case 2:
                      return 3;
                  case 1:
                      return 4;
                  // 5 is vertical
              }
              break;

          case Block::RAIL:
              switch ($meta) {
                  case 7:
                      return 6;
                  case 8:
                      return 7;
                  case 9:
                      return 8;
                  case 6:
                      return 9;
              }
              /* FALL-THROUGH */

          case Block::POWERED_RAIL:
          case Block::DETECTOR_RAIL:
          case Block::ACTIVATOR_RAIL:
              $power = $meta & ~0x7;
              switch ($meta & 0x7) {
                  case 1:
                      return 0 | $power;
                  case 0:
                      return 1 | $power;
                  case 5:
                      return 2 | $power;
                  case 4:
                      return 3 | $power;
                  case 2:
                      return 4 | $power;
                  case 3:
                      return 5 | $power;
              }
              break;

          case Block::RED_SANDSTONE_STAIRS:
          case Block::OAK_WOOD_STAIRS:
          case Block::COBBLESTONE_STAIRS:
          case Block::BRICK_STAIRS:
          case Block::STONE_BRICK_STAIRS:
          case Block::NETHER_BRICKS_STAIRS:
          case Block::SANDSTONE_STAIRS:
          case Block::SPRUCE_WOOD_STAIRS:
          case Block::BIRCH_WOOD_STAIRS:
          case Block::JUNGLE_WOOD_STAIRS:
          case Block::QUARTZ_STAIRS:
          case Block::ACACIA_WOODEN_STAIRS:
          case Block::DARK_OAK_WOODEN_STAIRS:
          case Block::PURPUR_STAIRS:
              switch ($meta) {
                  case 2:
                      return 0;
                  case 3:
                      return 1;
                  case 1:
                      return 2;
                  case 0:
                      return 3;
                  case 6:
                      return 4;
                  case 7:
                      return 5;
                  case 5:
                      return 6;
                  case 4:
                      return 7;
              }
              break;

          case Block::STONE_BUTTON:
          case Block::WOODEN_BUTTON: {
              $thrown = $meta & 0x8;
              switch ($meta & ~0x8) {
                  case 4:
                      return 3 | $thrown;
                  case 5:
                      return 2 | $thrown;
                  case 3:
                      return 5 | $thrown;
                  case 2:
                      return 4 | $thrown;
                  // 0 and 1 are vertical
              }
              break;
          }

          case Block::LEVER: {
              $thrown = $meta & 0x8;
              switch ($meta & ~0x8) {
                  case 3:
                      return 1 | $thrown;
                  case 4:
                      return 2 | $thrown;
                  case 2:
                      return 3 | $thrown;
                  case 1:
                      return 4 | $thrown;
                  case 6:
                      return 5 | $thrown;
                  case 5:
                      return 6 | $thrown;
                  case 0:
                      return 7 | $thrown;
                  case 7:
                      return 0 | $thrown;
              }
              break;
          }

          case Block::WOODEN_DOOR_BLOCK:
          case Block::IRON_DOOR_BLOCK:
          case Block::SPRUCE_DOOR_BLOCK:
          case Block::BIRCH_DOOR_BLOCK:
          case Block::JUNGLE_DOOR_BLOCK:
          case Block::ACACIA_DOOR_BLOCK:
          case Block::DARK_OAK_DOOR_BLOCK:
              if (($meta & 0x8) != 0) {
                  // door top halves contain no orientation information
                  break;
              }

              /* FALL-THROUGH */

          case Block::END_PORTAL_FRAME:
          case Block::COCOA_BLOCK:
          case Block::TRIPWIRE_HOOK: {
              $extra = $meta & ~0x3;
              $withoutFlags = $meta & 0x3;
              switch ($withoutFlags) {
                  case 1:
                      return 0 | $extra;
                  case 2:
                      return 1 | $extra;
                  case 3:
                      return 2 | $extra;
                  case 0:
                      return 3 | $extra;
              }
              break;
          }
          case Block::SIGN_POST:
          case Block::STANDING_BANNER:
              return ($meta + 12) % 16;

          case Block::LADDER:
          case Block::WALL_SIGN:
          case Block::WALL_BANNER:
          case Block::CHEST:
          case Block::FURNACE:
          case Block::BURNING_FURNACE:
          case Block::ENDER_CHEST:
          case Block::TRAPPED_CHEST:
          case Block::HOPPER_BLOCK: {
              $extra = $meta & 0x8;
              $withoutFlags = $meta & ~0x8;
              switch ($withoutFlags) {
                  case 5:
                      return 2 | $extra;
                  case 4:
                      return 3 | $extra;
                  case 2:
                      return 4 | $extra;
                  case 3:
                      return 5 | $extra;
              }
              break;
          }
          case Block::DISPENSER:
          case Block::DROPPER:
          case Block::END_ROD:
              $dispPower = $meta & 0x8;
              switch ($meta & ~0x8) {
                  case 5:
                      return 2 | $dispPower;
                  case 4:
                      return 3 | $dispPower;
                  case 2:
                      return 4 | $dispPower;
                  case 3:
                      return 5 | $dispPower;
              }
              break;
          case Block::PUMPKIN:
          case Block::JACK_O_LANTERN:
              switch ($meta) {
                  case 1:
                      return 0;
                  case 2:
                      return 1;
                  case 3:
                      return 2;
                  case 0:
                      return 3;
              }
              break;
          case Block::HAY_BALE:
          case Block::LOG:
          case Block::LOG2:
          case Block::QUARTZ_BLOCK:
          case Block::PURPUR_BLOCK:
          case Block::BONE_BLOCK:
              if ($meta >= 4 && $meta <= 11) $meta ^= 0xc;
              break;

          case Block::UNPOWERED_COMPARATOR:
          case Block::POWERED_COMPARATOR:
          case Block::UNPOWERED_REPEATER:
          case Block::POWERED_REPEATER:
              $dir = $meta & 0x03;
              $delay = $meta - $dir;
              switch ($dir) {
                  case 1:
                      return 0 | $delay;
                  case 2:
                      return 1 | $delay;
                  case 3:
                      return 2 | $delay;
                  case 0:
                      return 3 | $delay;
              }
              break;

          case Block::TRAPDOOR:
          case Block::IRON_TRAPDOOR:
              $withoutOrientation = $meta & ~0x3;
              $orientation = $meta & 0x3;
              switch ($orientation) {
                  case 3:
                      return 0 | $withoutOrientation;
                  case 2:
                      return 1 | $withoutOrientation;
                  case 0:
                      return 2 | $withoutOrientation;
                  case 1:
                      return 3 | $withoutOrientation;
              }

          case Block::PISTON:
          case Block::STICKY_PISTON:
          case Block::PISTON_HEAD:
          case 137: //Block::COMMAND_BLOCK
          case 188: //Block::REPEATING_COMMAND_BLOCK
          case 189: //Block::CHAIN_COMMAND_BLOCK
              $rest = $meta & ~0x7;
              switch ($meta & 0x7) {
                  case 5:
                      return 2 | $rest;
                  case 4:
                      return 3 | $rest;
                  case 2:
                      return 4 | $rest;
                  case 3:
                      return 5 | $rest;
              }
              break;

          case Block::BROWN_MUSHROOM_BLOCK:
          case Block::RED_MUSHROOM_BLOCK:
              if ($meta >= 10) return $meta;
              return ($meta * 7) % 10;

          case Block::VINE:
              return (($meta >> 1) | ($meta << 3)) & 0xf;

          case Block::FENCE_GATE:
          case Block::FENCE_GATE_SPRUCE:
          case Block::FENCE_GATE_BIRCH:
          case Block::FENCE_GATE_JUNGLE:
          case Block::FENCE_GATE_DARK_OAK:
          case Block::FENCE_GATE_ACACIA:
              return (($meta + 3) & 0x3) | ($meta & ~0x3);

          case Block::ANVIL:
              $damage = $meta & ~0x3;
              switch ($meta & 0x3) {
                  case 0:
                      return 1 | $damage;
                  case 2:
                      return 3 | $damage;
                  case 1:
                      return 2 | $damage;
                  case 3:
                      return 0 | $damage;
              }
              break;

          case Block::BED_BLOCK:
              return $meta & ~0x3 | ($meta - 1) & 0x3;

          case Block::SKULL_BLOCK:
          case Block::PURPLE_GLAZED_TERRACOTTA:
          case Block::WHITE_GLAZED_TERRACOTTA:
          case Block::ORANGE_GLAZED_TERRACOTTA:
          case Block::MAGENTA_GLAZED_TERRACOTTA:
          case Block::LIGHT_BLUE_GLAZED_TERRACOTTA:
          case Block::YELLOW_GLAZED_TERRACOTTA:
          case Block::LIME_GLAZED_TERRACOTTA:
          case Block::PINK_GLAZED_TERRACOTTA:
          case Block::GRAY_GLAZED_TERRACOTTA:
          case Block::SILVER_GLAZED_TERRACOTTA:
          case Block::CYAN_GLAZED_TERRACOTTA:
          case Block::BLUE_GLAZED_TERRACOTTA:
          case Block::BROWN_GLAZED_TERRACOTTA:
          case Block::GREEN_GLAZED_TERRACOTTA:
          case Block::RED_GLAZED_TERRACOTTA:
          case Block::BLACK_GLAZED_TERRACOTTA:
          case Block::OBSERVER:
              switch ($meta) {
                  case 2:
                      return 4;
                  case 3:
                      return 5;
                  case 4:
                      return 3;
                  case 5:
                      return 2;
              }
              break;

          case Block::NETHER_PORTAL:
              return ($meta + 1) & 0x1;

          case Block::ITEM_FRAME_BLOCK:
              switch ($meta) {
                  case 0:
                      return 3;
                  case 1:
                      return 2;
                  case 2:
                      return 0;
                  case 3:
                      return 1;
              }
              break;

      }

      return $meta;
  }

  public static function clockwise180(int $id, int $meta): int{
      switch ($id) {
          case Block::TORCH:
          case Block::UNLIT_REDSTONE_TORCH:
          case Block::REDSTONE_TORCH:
              switch ($meta) {
                  case 1:
                      return 2;
                  case 2:
                      return 1;
                  case 3:
                      return 4;
                  case 4:
                      return 3;
                  // 5 is vertical
              }
              break;

          case Block::RAIL:
              switch ($meta) {
                  case 6:
                      return 8;
                  case 7:
                      return 9;
                  case 8:
                      return 6;
                  case 9:
                      return 7;
              }
              /* FALL-THROUGH */

          case Block::POWERED_RAIL:
          case Block::DETECTOR_RAIL:
          case Block::ACTIVATOR_RAIL:
              switch ($meta & 0x7) {
                  case 0:
                      return 0 | ($meta & ~0x7);
                  case 1:
                      return 1 | ($meta & ~0x7);
                  case 2:
                      return 3 | ($meta & ~0x7);
                  case 3:
                      return 2 | ($meta & ~0x7);
                  case 4:
                      return 5 | ($meta & ~0x7);
                  case 5:
                      return 4 | ($meta & ~0x7);
              }
              break;

          case Block::RED_SANDSTONE_STAIRS:
          case Block::OAK_WOOD_STAIRS:
          case Block::COBBLESTONE_STAIRS:
          case Block::BRICK_STAIRS:
          case Block::STONE_BRICK_STAIRS:
          case Block::NETHER_BRICKS_STAIRS:
          case Block::SANDSTONE_STAIRS:
          case Block::SPRUCE_WOOD_STAIRS:
          case Block::BIRCH_WOOD_STAIRS:
          case Block::JUNGLE_WOOD_STAIRS:
          case Block::QUARTZ_STAIRS:
          case Block::ACACIA_WOODEN_STAIRS:
          case Block::DARK_OAK_WOODEN_STAIRS:
          case Block::PURPUR_STAIRS:
              switch ($meta) {
                  case 0:
                      return 1;
                  case 1:
                      return 0;
                  case 2:
                      return 3;
                  case 3:
                      return 2;
                  case 4:
                      return 5;
                  case 5:
                      return 4;
                  case 6:
                      return 7;
                  case 7:
                      return 6;
              }
              break;

          case Block::STONE_BUTTON:
          case Block::WOODEN_BUTTON: {
              $thrown = $meta & 0x8;
              switch ($meta & ~0x8) {
                  case 2:
                      return 3 | $thrown;
                  case 3:
                      return 2 | $thrown;
                  case 4:
                      return 5 | $thrown;
                  case 5:
                      return 4 | $thrown;
                  // 0 and 1 are vertical
              }
              break;
          }

          case Block::LEVER: {
              $thrown = $meta & 0x8;
              switch ($meta & ~0x8) {
                  case 1:
                      return 2 | $thrown;
                  case 2:
                      return 1 | $thrown;
                  case 3:
                      return 4 | $thrown;
                  case 4:
                      return 3 | $thrown;
                  case 5:
                      return 5 | $thrown;
                  case 6:
                      return 6 | $thrown;
                  case 7:
                      return 7 | $thrown;
                  case 0:
                      return 0 | $thrown;
              }
              break;
          }

          case Block::WOODEN_DOOR_BLOCK:
          case Block::IRON_DOOR_BLOCK:
          case Block::SPRUCE_DOOR_BLOCK:
          case Block::BIRCH_DOOR_BLOCK:
          case Block::JUNGLE_DOOR_BLOCK:
          case Block::ACACIA_DOOR_BLOCK:
          case Block::DARK_OAK_DOOR_BLOCK:
              if (($meta & 0x8) != 0) {
                  // door top halves contain no orientation information
                  break;
              }

              /* FALL-THROUGH */

          case Block::END_PORTAL_FRAME:
          case Block::COCOA_BLOCK:
          case Block::TRIPWIRE_HOOK: {
              $extra = $meta & ~0x3;
              $withoutFlags = $meta & 0x3;
              switch ($withoutFlags) {
                  case 0:
                      return 2 | $extra;
                  case 1:
                      return 3 | $extra;
                  case 2:
                      return 0 | $extra;
                  case 3:
                      return 1 | $extra;
              }
              break;
          }
          case Block::SIGN_POST:
          case Block::STANDING_BANNER:
              return ($meta + 8) % 16;

          case Block::LADDER:
          case Block::WALL_SIGN:
          case Block::WALL_BANNER:
          case Block::CHEST:
          case Block::FURNACE:
          case Block::BURNING_FURNACE:
          case Block::ENDER_CHEST:
          case Block::TRAPPED_CHEST:
          case Block::HOPPER_BLOCK: {
              $extra = $meta & 0x8;
              $withoutFlags = $meta & ~0x8;
              switch ($withoutFlags) {
                  case 2:
                      return 3 | $extra;
                  case 3:
                      return 2 | $extra;
                  case 4:
                      return 5 | $extra;
                  case 5:
                      return 4 | $extra;
              }
              break;
          }
          case Block::DISPENSER:
          case Block::DROPPER:
          case Block::END_ROD:
              $dispPower = $meta & 0x8;
              switch ($meta & ~0x8) {
                  case 2:
                      return 3 | $dispPower;
                  case 3:
                      return 2 | $dispPower;
                  case 4:
                      return 5 | $dispPower;
                  case 5:
                      return 4 | $dispPower;
              }
              break;

          case Block::PUMPKIN:
          case Block::JACK_O_LANTERN:
              switch ($meta) {
                  case 0:
                      return 2;
                  case 1:
                      return 3;
                  case 2:
                      return 0;
                  case 3:
                      return 1;
              }
              break;

          case Block::HAY_BALE:
          case Block::LOG:
          case Block::LOG2:
          case Block::QUARTZ_BLOCK:
          case Block::PURPUR_BLOCK:
          case Block::BONE_BLOCK:
              break;

          case Block::UNPOWERED_COMPARATOR:
          case Block::POWERED_COMPARATOR:
          case Block::UNPOWERED_REPEATER:
          case Block::POWERED_REPEATER:
              $dir = $meta & 0x03;
              $delay = $meta - $dir;
              switch ($dir) {
                  case 0:
                      return 2 | $delay;
                  case 1:
                      return 3 | $delay;
                  case 2:
                      return 0 | $delay;
                  case 3:
                      return 1 | $delay;
              }
              break;

          case Block::TRAPDOOR:
          case Block::IRON_TRAPDOOR:
              $withoutOrientation = $meta & ~0x3;
              $orientation = $meta & 0x3;
              switch ($orientation) {
                  case 0:
                      return 1 | $withoutOrientation;
                  case 1:
                      return 0 | $withoutOrientation;
                  case 2:
                      return 3 | $withoutOrientation;
                  case 3:
                      return 2 | $withoutOrientation;
              }
              break;

          case Block::PISTON:
          case Block::STICKY_PISTON:
          case Block::PISTON_HEAD:
          case 137: //Block::COMMAND_BLOCK
          case 188: //Block::REPEATING_COMMAND_BLOCK
          case 189: //Block::CHAIN_COMMAND_BLOCK
              $rest = $meta & ~0x7;
              switch ($meta & 0x7) {
                  case 2:
                      return 3 | $rest;
                  case 3:
                      return 2 | $rest;
                  case 4:
                      return 5 | $rest;
                  case 5:
                      return 4 | $rest;
              }
              break;

          case Block::BROWN_MUSHROOM_BLOCK:
          case Block::RED_MUSHROOM_BLOCK:
              if ($meta >= 10) return $meta;
              return ($meta * 9) % 10;

          case Block::VINE:
              return (($meta << 2) | ($meta >> 2)) & 0xf;

          case Block::FENCE_GATE:
          case Block::FENCE_GATE_SPRUCE:
          case Block::FENCE_GATE_BIRCH:
          case Block::FENCE_GATE_JUNGLE:
          case Block::FENCE_GATE_DARK_OAK:
          case Block::FENCE_GATE_ACACIA:
              return (($meta + 2) & 0x3) | ($meta & ~0x3);

          case Block::ANVIL:
              $damage = $meta & ~0x3;
              switch ($meta & 0x3) {
                  case 0:
                      return 2 | $damage;
                  case 2:
                      return 0 | $damage;
                  case 1:
                      return 3 | $damage;
                  case 3:
                      return 1 | $damage;
              }
              break;

          case Block::BED_BLOCK:
              return $meta & ~0x3 | ($meta + 2) & 0x3;

          case Block::SKULL_BLOCK:
          case Block::PURPLE_GLAZED_TERRACOTTA:
          case Block::WHITE_GLAZED_TERRACOTTA:
          case Block::ORANGE_GLAZED_TERRACOTTA:
          case Block::MAGENTA_GLAZED_TERRACOTTA:
          case Block::LIGHT_BLUE_GLAZED_TERRACOTTA:
          case Block::YELLOW_GLAZED_TERRACOTTA:
          case Block::LIME_GLAZED_TERRACOTTA:
          case Block::PINK_GLAZED_TERRACOTTA:
          case Block::GRAY_GLAZED_TERRACOTTA:
          case Block::SILVER_GLAZED_TERRACOTTA:
          case Block::CYAN_GLAZED_TERRACOTTA:
          case Block::BLUE_GLAZED_TERRACOTTA:
          case Block::BROWN_GLAZED_TERRACOTTA:
          case Block::GREEN_GLAZED_TERRACOTTA:
          case Block::RED_GLAZED_TERRACOTTA:
          case Block::BLACK_GLAZED_TERRACOTTA:
          case Block::OBSERVER:
              switch ($meta) {
                  case 2:
                      return 3;
                  case 3:
                      return 2;
                  case 4:
                      return 5;
                  case 5:
                      return 4;
              }
              break;

          case Block::NETHER_PORTAL:
              break;

          case Block::ITEM_FRAME_BLOCK:
              switch ($meta) {
                  case 0:
                      return 1;
                  case 1:
                      return 0;
                  case 2:
                      return 3;
                  case 3:
                      return 2;
              }
              break;

      }

      return $meta;
  }
}
