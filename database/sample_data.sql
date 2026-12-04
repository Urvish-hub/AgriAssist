-- ============================================================================
-- AgriAssist - Safe Reference & Sample Seed Data (Phase 2)
-- Note: Does NOT create any default admin account with a known password.
-- See DATABASE_DOCUMENTATION.md for secure one-time admin provisioning.
-- ============================================================================

USE `agriassist`;

SET NAMES utf8mb4;

-- ----------------------------------------------------------------------------
-- 1. Equipment Categories
-- ----------------------------------------------------------------------------
INSERT INTO `equipment_categories` (`category_name`, `description`, `is_active`) VALUES
('Tractors', 'Utility and heavy-duty tractors for plowing, tilling, and haulage.', 1),
('Harvesters', 'Combine harvesters and threshers for efficient grain harvesting.', 1),
('Seeders & Planters', 'Precision seed drills, planters, and transplanters.', 1),
('Sprayers', 'Boom sprayers, knapsack power sprayers, and mist blowers.', 1),
('Tillage Equipment', 'Rotavators, cultivators, disc harrows, and mouldboard plows.', 1),
('Irrigation Systems', 'Water pumps, sprinkler sets, and drip irrigation accessories.', 1);

-- ----------------------------------------------------------------------------
-- 2. Crops
-- ----------------------------------------------------------------------------
INSERT INTO `crops` (`crop_name`, `crop_category`, `scientific_name`, `typical_season`, `description`, `is_active`) VALUES
('Wheat', 'Cereals', 'Triticum aestivum', 'rabi', 'Major winter cereal crop grown across irrigated and rainfed regions.', 1),
('Rice (Paddy)', 'Cereals', 'Oryza sativa', 'kharif', 'Staple monsoon cereal crop requiring flooded or moist field conditions.', 1),
('Cotton', 'Fiber Crops', 'Gossypium hirsutum', 'kharif', 'Commercial fiber crop sensitive to bollworms and sucking pests.', 1),
('Sugarcane', 'Cash Crops', 'Saccharum officinarum', 'perennial', 'Long-duration cash crop requiring scheduled irrigation and nutrient care.', 1),
('Tomato', 'Vegetables', 'Solanum lycopersicum', 'all', 'High-value horticultural crop prone to blight and viral curl.', 1),
('Soybean', 'Oilseeds & Pulses', 'Glycine max', 'kharif', 'Protein-rich oilseed crop grown primarily during the monsoon season.', 1);

-- ----------------------------------------------------------------------------
-- 3. Initial Diseases (linked to seeded crops)
-- ----------------------------------------------------------------------------
INSERT INTO `diseases` (`crop_id`, `disease_name`, `pathogen_type`, `description`, `general_prevention`, `is_active`)
SELECT `crop_id`, 'Wheat Leaf Rust', 'fungal', 'Orange-brown pustules on wheat leaves reducing photosynthetic area.', 'Use rust-resistant varieties and avoid excessive nitrogen application.', 1
FROM `crops` WHERE `crop_name` = 'Wheat';

INSERT INTO `diseases` (`crop_id`, `disease_name`, `pathogen_type`, `description`, `general_prevention`, `is_active`)
SELECT `crop_id`, 'Rice Blast', 'fungal', 'Diamond-shaped lesions on leaves and neck rot in paddy.', 'Maintain balanced fertilization, proper spacing, and clean seed treatment.', 1
FROM `crops` WHERE `crop_name` = 'Rice (Paddy)';

INSERT INTO `diseases` (`crop_id`, `disease_name`, `pathogen_type`, `description`, `general_prevention`, `is_active`)
SELECT `crop_id`, 'Cotton Leaf Curl', 'viral', 'Upward curling and thickening of veins transmitted by whiteflies.', 'Control whitefly vectors early and remove infected volunteer plants.', 1
FROM `crops` WHERE `crop_name` = 'Cotton';

INSERT INTO `diseases` (`crop_id`, `disease_name`, `pathogen_type`, `description`, `general_prevention`, `is_active`)
SELECT `crop_id`, 'Early Blight', 'fungal', 'Concentric dark brown rings on older tomato leaves.', 'Practice crop rotation, mulching, and avoid overhead irrigation.', 1
FROM `crops` WHERE `crop_name` = 'Tomato';

-- ----------------------------------------------------------------------------
-- 4. Initial Symptoms
-- ----------------------------------------------------------------------------
INSERT INTO `symptoms` (`symptom_name`, `plant_part`, `description`, `is_active`) VALUES
('Yellowing of Leaves (Chlorosis)', 'leaf', 'General or interveinal yellowing indicating nutrient deficiency or disease.', 1),
('Brown or Black Leaf Spots', 'leaf', 'Necrotic circular or irregular lesions appearing on foliage.', 1),
('Leaf Curling or Puckering', 'leaf', 'Upward or downward curling often associated with sucking pests or viruses.', 1),
('Stem Wilting or Soft Rot', 'stem', 'Sudden drooping or softening of the main stem near soil level.', 1),
('Root Discoloration or Decay', 'root', 'Darkened, brittle, or rotting root system reducing water uptake.', 1),
('Fruit Blemishes or Rot', 'fruit', 'Sunken spots, cracking, or premature fruit drop.', 1),
('Stunted Plant Growth', 'whole_plant', 'Noticeably shorter plants compared to healthy field sections.', 1);

-- ----------------------------------------------------------------------------
-- 5. Forum Categories
-- ----------------------------------------------------------------------------
INSERT INTO `forum_categories` (`category_name`, `description`, `is_active`) VALUES
('Crop Health & Pest Control', 'Discuss crop diseases, pest outbreaks, and organic or chemical remedies.', 1),
('Equipment & Mechanization', 'Share experiences with tractors, implements, and rental tips.', 1),
('Soil & Irrigation Management', 'Best practices for soil testing, composting, and water conservation.', 1),
('Market & Seasonal Planning', 'Seasonal crop selection, storage, and local harvest planning.', 1);

-- ----------------------------------------------------------------------------
-- 6. Blog Categories
-- ----------------------------------------------------------------------------
INSERT INTO `blog_categories` (`category_name`, `description`, `is_active`) VALUES
('Modern Farming Techniques', 'Guides on precision agriculture, crop rotation, and yield optimization.', 1),
('Plant Protection & Advisory', 'Expert articles on identifying and preventing seasonal crop diseases.', 1),
('Farm Machinery Care', 'Maintenance checklists and safe operation tips for agricultural equipment.', 1),
('Sustainable Agriculture', 'Water-saving irrigation, soil health, and eco-friendly farming practices.', 1);
