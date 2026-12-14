-- ==========================================================
-- AGRIVA Agricultural Marketplace Seed Data
-- ==========================================================

SET FOREIGN_KEY_CHECKS = 0;

-- 1. Roles
INSERT INTO roles (id, name, display_name_en, display_name_ta, description) VALUES
(1, 'super_admin', 'Super Administrator', 'தலைமை நிர்வாகி', 'Full system access, platform settings, role management, and financial audits'),
(2, 'staff', 'Operations Staff', 'பணியாளர்', 'Department-specific access based on assigned permissions'),
(3, 'farmer', 'Farmer / Producer', 'விவசாயி / உற்பத்தியாளர்', 'Manages farms, harvests, daily availability, prices, and farm orders'),
(4, 'delivery_partner', 'Delivery Partner', 'டெலிவரி கூட்டாளர்', 'Accepts delivery dispatches, navigates routes, and fulfills orders'),
(5, 'customer', 'Customer', 'வாடிக்கையாளர்', 'Browses fresh produce, places orders, chooses pickup or home delivery');

-- 2. Granular Permissions
INSERT INTO permissions (id, code, name_en, name_ta, category) VALUES
(1, 'ops.manage_orders', 'Manage All Orders', 'அனைத்து ஆர்டர்களையும் நிர்வகித்தல்', 'Operations'),
(2, 'ops.dispute_resolution', 'Resolve Customer Disputes', 'வாடிக்கையாளர் புகார்களைத் தீர்த்தல்', 'Operations'),
(3, 'verify.farmers', 'Verify Farmer & Farm Profiles', 'விவசாயி விவரங்களைச் சரிபார்த்தல்', 'Farmer Verification'),
(4, 'verify.organic_certs', 'Validate Organic Certifications', 'இயற்கை சான்றிதழ்களைச் சரிபார்த்தல்', 'Farmer Verification'),
(5, 'finance.manage_settlements', 'Process Farmer Settlements', 'விவசாயி கணக்குத் தீர்வுகளைச் செயலாக்குதல்', 'Finance'),
(6, 'finance.refunds', 'Authorize Customer Refunds', 'பணத்தைத் திரும்பப்பெறுதலை அனுமதித்தல்', 'Finance'),
(7, 'finance.platform_fees', 'Audit Platform Revenue & Commission', 'தள வருவாய் மற்றும் கமிஷனை தணிக்கை செய்தல்', 'Finance'),
(8, 'delivery.fleet_monitor', 'Monitor Live Delivery Fleet', 'நேரலை டெலிவரி குழுவைக் கண்காணித்தல்', 'Delivery Operations'),
(9, 'delivery.manual_dispatch', 'Manual Delivery Dispatch Override', 'கையேடு டெலிவரி ஒதுக்கீடு', 'Delivery Operations');

-- 3. Role Permissions (Super Admin gets all)
INSERT INTO role_permissions (role_id, permission_id) VALUES
(1, 1), (1, 2), (1, 3), (1, 4), (1, 5), (1, 6), (1, 7), (1, 8), (1, 9);

-- 4. Categories
INSERT INTO categories (id, slug, name_en, name_ta, description_en, description_ta, icon, image_url, display_order) VALUES
(1, 'vegetables', 'Farm Fresh Vegetables', 'பண்ணை காய்கறிகள்', 'Directly harvested country and hybrid vegetables', 'பண்ணையிலிருந்து நேரடியாக அறுவடை செய்யப்பட்ட காய்கறிகள்', 'carrot', '/assets/images/categories/vegetables.jpg', 1),
(2, 'fruits', 'Orchard Fresh Fruits', 'தோட்ட பழங்கள்', 'Naturally ripened tropical, seasonal and hill fruits', 'இயற்கையாக பழுக்க வைக்கப்பட்ட பழங்கள்', 'apple-alt', '/assets/images/categories/fruits.jpg', 2),
(3, 'dairy-honey', 'Farm Dairy & Forest Honey', 'பால் பொருட்கள் & தேன்', 'Pure A2 milk, country cow ghee, raw unprocessed forest honey', 'தூய நாட்டுப் பால், நெய் மற்றும் தூய மலைத்தேன்', 'egg', '/assets/images/categories/dairy-honey.jpg', 3),
(4, 'grains-millets', 'Heritage Rice & Millets', 'பாரம்பரிய அரிசி & சிறுதானியங்கள்', 'Traditional medicinal rice varieties and nutrient-rich millets', 'பாரம்பரிய மருத்துவ அரிசி மற்றும் சத்துமிக்க சிறுதானியங்கள்', 'seedling', '/assets/images/categories/grains-millets.jpg', 4),
(5, 'spices-herbs', 'Fresh Spices & Greens', 'மசாலாக்கள் & கீரைகள்', 'Aromatic spices from western ghats and daily fresh greens', 'மேற்கு தொடர்ச்சி மலையின் நறுமண மசாலாக்கள் & புதிய கீரைகள்', 'pepper-hot', '/assets/images/categories/spices-herbs.jpg', 5),
(6, 'hydroponics', 'Hydroponics & Exotic Greens', 'ஹைட்ரோபோனிக்ஸ் & கீரைகள்', 'Pesticide-free hydroponic lettuce, herbs and microgreens', 'பூச்சிக்கொல்லி இல்லாத சுத்தமான கீரைகள்', 'spa', '/assets/images/categories/hydroponics.jpg', 6);

-- 5. Users (Password is 'password123' for all demo accounts)
-- Hash: $2y$10$ZOyOUxd2Y3sTsC4q7Z58ZeMhZxZUd9MS4wrMQxGdzghQuX6lVMkei
INSERT INTO users (id, email, phone, password_hash, full_name, role_id, status, preferred_language, avatar_url) VALUES
-- Admin
(1, 'admin@agriva.com', '+919876500001', '$2y$10$ZOyOUxd2Y3sTsC4q7Z58ZeMhZxZUd9MS4wrMQxGdzghQuX6lVMkei', 'Super Admin Sundar', 1, 'active', 'en', 'https://images.unsplash.com/photo-1472099645785-5658abf4ff4e?auto=format&fit=crop&w=200&q=80'),

-- Staff Accounts with Granular Roles
(2, 'staff.ops@agriva.com', '+919876500002', '$2y$10$ZOyOUxd2Y3sTsC4q7Z58ZeMhZxZUd9MS4wrMQxGdzghQuX6lVMkei', 'Kavitha (Operations)', 2, 'active', 'en', 'https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?auto=format&fit=crop&w=200&q=80'),
(3, 'staff.verify@agriva.com', '+919876500003', '$2y$10$ZOyOUxd2Y3sTsC4q7Z58ZeMhZxZUd9MS4wrMQxGdzghQuX6lVMkei', 'Ramesh (Farmer Verification)', 2, 'active', 'ta', 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&fit=crop&w=200&q=80'),
(4, 'staff.finance@agriva.com', '+919876500004', '$2y$10$ZOyOUxd2Y3sTsC4q7Z58ZeMhZxZUd9MS4wrMQxGdzghQuX6lVMkei', 'Priya (Finance & Settlements)', 2, 'active', 'en', 'https://images.unsplash.com/photo-1580489944761-15a19d654956?auto=format&fit=crop&w=200&q=80'),
(5, 'staff.delivery@agriva.com', '+919876500005', '$2y$10$ZOyOUxd2Y3sTsC4q7Z58ZeMhZxZUd9MS4wrMQxGdzghQuX6lVMkei', 'Manikandan (Fleet Ops)', 2, 'active', 'ta', 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?auto=format&fit=crop&w=200&q=80'),

-- Farmers
(6, 'farmer.selvam@agriva.com', '+919876500010', '$2y$10$ZOyOUxd2Y3sTsC4q7Z58ZeMhZxZUd9MS4wrMQxGdzghQuX6lVMkei', 'Selvakumar Palanisamy', 3, 'active', 'ta', '/assets/images/farmers/farmer-selvam.jpg'),
(7, 'farmer.arumugam@agriva.com', '+919876500011', '$2y$10$ZOyOUxd2Y3sTsC4q7Z58ZeMhZxZUd9MS4wrMQxGdzghQuX6lVMkei', 'Arumugam Krishnan', 3, 'active', 'ta', '/assets/images/farmers/farmer-arumugam.jpg'),
(8, 'farmer.lakshmi@agriva.com', '+919876500012', '$2y$10$ZOyOUxd2Y3sTsC4q7Z58ZeMhZxZUd9MS4wrMQxGdzghQuX6lVMkei', 'Lakshmi Ammal', 3, 'active', 'ta', '/assets/images/farmers/farmer-lakshmi.jpg'),
(9, 'farmer.murugan@agriva.com', '+919876500013', '$2y$10$ZOyOUxd2Y3sTsC4q7Z58ZeMhZxZUd9MS4wrMQxGdzghQuX6lVMkei', 'Murugan Velayutham', 3, 'active', 'ta', '/assets/images/farmers/farmer-murugan.jpg'),

-- Delivery Partners
(10, 'delivery.karthik@agriva.com', '+919876500020', '$2y$10$ZOyOUxd2Y3sTsC4q7Z58ZeMhZxZUd9MS4wrMQxGdzghQuX6lVMkei', 'Karthik Raja', 4, 'active', 'ta', 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=200&q=80'),
(11, 'delivery.saravanan@agriva.com', '+919876500021', '$2y$10$ZOyOUxd2Y3sTsC4q7Z58ZeMhZxZUd9MS4wrMQxGdzghQuX6lVMkei', 'Saravanan Muthu', 4, 'active', 'en', 'https://images.unsplash.com/photo-1519085360753-af0119f7cbe7?auto=format&fit=crop&w=200&q=80'),
(12, 'delivery.anand@agriva.com', '+919876500022', '$2y$10$ZOyOUxd2Y3sTsC4q7Z58ZeMhZxZUd9MS4wrMQxGdzghQuX6lVMkei', 'Anand Kumar', 4, 'active', 'ta', 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&fit=crop&w=200&q=80'),

-- Customers
(13, 'customer.anitha@agriva.com', '+919876500030', '$2y$10$ZOyOUxd2Y3sTsC4q7Z58ZeMhZxZUd9MS4wrMQxGdzghQuX6lVMkei', 'Anitha Ramanathan', 5, 'active', 'en', 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=200&q=80'),
(14, 'customer.vijay@agriva.com', '+919876500031', '$2y$10$ZOyOUxd2Y3sTsC4q7Z58ZeMhZxZUd9MS4wrMQxGdzghQuX6lVMkei', 'Vijay Narayanan', 5, 'active', 'ta', 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?auto=format&fit=crop&w=200&q=80');

-- 6. Staff Detail Records & Permissions Linking
INSERT INTO staff (id, user_id, staff_code, department, job_title) VALUES
(1, 2, 'STF-OPS-01', 'operations', 'Senior Operations Lead'),
(2, 3, 'STF-VRF-02', 'farmer_verification', 'Agricultural Quality Officer'),
(3, 4, 'STF-FIN-03', 'finance', 'Lead Financial Auditor'),
(4, 5, 'STF-DEL-04', 'delivery_ops', 'Fleet Dispatch Coordinator');

INSERT INTO staff_permissions (staff_id, permission_id) VALUES
(1, 1), (1, 2), -- Ops: Manage Orders, Disputes
(2, 3), (2, 4), -- Verify: Farmers, Organic Certs
(3, 5), (3, 6), (3, 7), -- Finance: Settlements, Refunds, Fees
(4, 8), (4, 9); -- Delivery: Fleet Monitor, Manual Dispatch

-- 7. Farmers & Farms
INSERT INTO farmers (id, user_id, farmer_code, id_proof_number, verification_status, bank_account_holder, bank_account_number, bank_ifsc, bank_name, upi_id, total_earnings, rating, reviews_count) VALUES
(1, 6, 'AG-FRM-001', 'AADHAAR-8934-2918', 'verified', 'Selvakumar Palanisamy', '50100239485123', 'HDFC0001234', 'HDFC Bank, Pollachi', 'selvamfarm@okhdfcbank', 42850.00, 4.90, 48),
(2, 7, 'AG-FRM-002', 'AADHAAR-6712-4491', 'verified', 'Arumugam Krishnan', '60210019284711', 'SBIN0004567', 'State Bank of India, Salem', 'arumugamorchards@oksbi', 36200.00, 4.85, 34),
(3, 8, 'AG-FRM-003', 'AADHAAR-3312-9012', 'verified', 'Lakshmi Ammal', '30918239102938', 'IOBA0001892', 'Indian Overseas Bank, Dindigul', 'lakshmidairy@okicici', 29400.00, 4.95, 52),
(4, 9, 'AG-FRM-004', 'AADHAAR-5519-8172', 'verified', 'Murugan Velayutham', '40192837461928', 'ICIC0000982', 'ICICI Bank, Thanjavur', 'muruganheritage@okaxis', 51200.00, 4.92, 60);

INSERT INTO farms (id, farmer_id, farm_name, farm_name_ta, about_story, about_story_ta, address, village, district, state, pincode, latitude, longitude, farm_size_acres, is_organic_certified, organic_cert_number, pickup_instructions, banner_image) VALUES
(1, 1, 'Selvam Organic Groves & Vegetables', 'செல்வம் இயற்கை பழத்தோட்டம் & காய்கறிகள்', '3rd generation family-run certified organic farm practicing Jeevamrutham soil revival and zero chemicals.', '3 தலைமுறைகளாக ஜீவாமிர்தம் மற்றும் பாரம்பரிய இயற்கை முறையில் பயிரிடப்படும் பண்ணை.', 'SF No 241, Anaimalai Main Road', 'Aliyar', 'Coimbatore', 'Tamil Nadu', '642101', 10.58920000, 76.97230000, 12.5, 1, 'TNOCD-2023-ORG-9921', 'Come to the main gate near green canopy. Call farmer before reaching.', '/assets/images/farmers/farm-banner-1.jpg'),
(2, 2, 'Arumugam Fruit Orchards', 'ஆறுமுகம் பழத் தோட்டங்கள்', 'Specializes in naturally tree-ripened Alphonso, Banganapalli mangoes, and sweet red guavas without calcium carbide.', 'கார்பைடு இல்லாமல் இயற்கையாக மரத்திலேயே பழுக்க வைக்கப்பட்ட பழங்கள்.', 'Survey 118, Omalur Road', 'Mecheri', 'Salem', 'Tamil Nadu', '636453', 11.75830000, 77.92610000, 18.0, 1, 'TNOCD-2024-ORG-1029', 'Farm entrance on right after canal bridge. Gate is open 7 AM - 6 PM.', '/assets/images/farmers/farm-banner-2.jpg'),
(3, 3, 'Lakshmi Traditional Dairy & Hill Honey', 'லட்சுமி பாரம்பரிய பால்பண்ணை & மலைத்தேன்', 'Free grazing native Kangayam cows giving high-nutrition A2 milk and raw forest honey extracted ethically.', 'சுதந்திரமாக மேயும் நாட்டு காங்கேயம் பசுக்கள் மற்றும் மேற்கு தொடர்ச்சி மலைத்தேன்.', 'Natham Hills Road', 'Sanarpatti', 'Dindigul', 'Tamil Nadu', '624003', 10.36730000, 78.01230000, 8.0, 1, 'TNOCD-2022-DAIRY-441', 'Pickup counter near the dairy parlor. Glass bottles provided.', '/assets/images/farmers/farm-banner-3.jpg'),
(4, 4, 'Murugan Heritage Rice & Golden Millets', 'முருகன் பாரம்பரிய அரிசி & சிறுதானியங்கள்', 'Cultivating sacred traditional rice like Karuppu Kavuni, Mappillai Samba, and cold-pressed cold oils in Kaveri Delta.', 'காவிரி டெல்டாவில் பாரம்பரிய கருப்பு கவுனி, மாப்பிள்ளை சம்பா மற்றும் மரச்செக்கு எண்ணெய்கள்.', 'Cauvery River Basin Road', 'Thiruvaiyaru', 'Thanjavur', 'Tamil Nadu', '613204', 10.88000000, 79.10000000, 25.0, 1, 'TNOCD-2021-PADDY-089', 'Grain storehouse located right next to the historic granary temple road.', '/assets/images/farmers/farm-banner-4.jpg');

-- 8. Delivery Partners
INSERT INTO delivery_partners (id, user_id, partner_code, vehicle_type, vehicle_number, driving_license_number, is_online, is_fulltime, priority_score, current_latitude, current_longitude, active_deliveries_count, total_trips_completed, rating, verification_status) VALUES
(1, 10, 'AG-DEL-101', 'two_wheeler', 'TN-37-BY-4512', 'DL-TN37-2021-9921', 1, 1, 98.50, 10.5910, 76.9740, 1, 312, 4.92, 'verified'),
(2, 11, 'AG-DEL-102', 'electric_scooter', 'TN-27-AZ-8819', 'DL-TN27-2022-3819', 1, 1, 94.00, 11.7600, 77.9300, 0, 245, 4.88, 'verified'),
(3, 12, 'AG-DEL-103', 'auto_van', 'TN-57-CV-1092', 'DL-TN57-2020-1102', 0, 0, 85.00, 10.3700, 78.0200, 0, 118, 4.80, 'verified');

-- 9. Customers
INSERT INTO customers (id, user_id, default_address, city, state, pincode, latitude, longitude, wallet_balance) VALUES
(1, 13, 'Flat 4B, Emerald Heights, Race Course Road', 'Coimbatore', 'Tamil Nadu', '641018', 11.0018, 76.9629, 250.00),
(2, 14, 'No 14, Kamarajar Salai, Fairlands', 'Salem', 'Tamil Nadu', '636016', 11.6643, 78.1460, 100.00);

-- 10. Products Catalog
INSERT INTO products (id, farmer_id, category_id, title_en, title_ta, description_en, description_ta, unit, unit_value, base_price, image_url, is_organic, harvest_freshness_hours, shelf_life_days, storage_type, min_order_qty, max_order_qty, rating, reviews_count) VALUES
-- Farmer 1 (Selvam)
(1, 1, 1, 'Organic Country Tomatoes (Naatu Thakkali)', 'நாட்டுத் தக்காளி', 'Naturally tangy, sun-ripened heritage country tomatoes harvested at dawn. Rich in lycopene.', 'பாரம்பரிய புளிப்பு சுவை கொண்ட, நஞ்சில்லா இயற்கை நாட்டு தக்காளி.', 'kg', '1 kg', 45.00, '/assets/images/products/tomatoes.jpg', 1, 6, 5, 'ambient', 1, 10, 4.90, 18),
(2, 1, 1, 'Fresh Tender Ladyfinger (Okra / Vendakkai)', 'புதிய வெண்டைக்காய்', 'Crispy, non-slimy tender okra handpicked early morning. Great for curries and stir fries.', 'முற்றாத, மெல்லிய, பிஞ்சு வெண்டைக்காய்.', 'kg', '500 g', 30.00, '/assets/images/products/ladyfinger.jpg', 1, 8, 4, 'cool_dry', 1, 8, 4.85, 12),
(3, 1, 1, 'Farm Fresh Small Onions (Chinna Vengayam)', 'சாம்பார் சின்ன வெங்காயம்', 'Pungent, highly aromatic shallots grown in rich red soil. Essential for Tamil sambar.', 'சுவையான மற்றும் மருத்துவ குணம் நிறைந்த செம்மண் சின்ன வெங்காயம்.', 'kg', '1 kg', 75.00, '/assets/images/products/small-onions.jpg', 1, 24, 20, 'ambient', 1, 15, 4.95, 22),
(4, 1, 5, 'Pure Salem Curcuma Turmeric (Manjal Kizhangu)', 'இயற்கை விரலி மஞ்சள்', 'Fresh raw unpolished organic turmeric rhizomes with exceptionally high curcumin content.', 'குர்குமின் சத்து நிறைந்த நஞ்சில்லா பச்சை விரலி மஞ்சள்.', 'kg', '500 g', 60.00, '/assets/images/products/turmeric.jpg', 1, 12, 14, 'ambient', 1, 5, 5.00, 9),

-- Farmer 2 (Arumugam)
(5, 2, 2, 'Carbide-Free Alphonso Mangoes', 'இயற்கை அல்போன்சா மாம்பழம்', 'Sweet, golden, fragrant Alphonso mangoes ripened with hay in traditional dark chambers.', 'வைக்கோலில் வைத்து இயற்கையாக பழுக்க வைக்கப்பட்ட தித்திக்கும் மாம்பழம்.', 'kg', '1 kg (approx 3 pcs)', 180.00, '/assets/images/products/mangoes.jpg', 1, 12, 6, 'ambient', 1, 10, 4.95, 30),
(6, 2, 2, 'Fresh Red Guava (Sivappu Koyya)', 'நாட்டு சிவப்பு கொய்யா', 'Crunchy pink-flesh organic guavas loaded with Vitamin C and dietary fiber.', 'வைட்டமின் சி நிறைந்த இனிப்பான இளஞ்சிவப்பு நாட்டு கொய்யாப்பழம்.', 'kg', '1 kg', 65.00, '/assets/images/products/guava.jpg', 1, 10, 4, 'cool_dry', 1, 8, 4.80, 14),
(7, 2, 2, 'Sweet Red Papaya (Pappali)', 'இயற்கை பப்பாளி பழம்', 'Tree-ripened sweet organic papaya with deep orange nutritious pulp.', 'இயற்கையான முறையில் மரத்தில் கனிந்த சத்துமிக்க பப்பாளி.', 'piece', '1 piece (~1.2 kg)', 50.00, '/assets/images/products/papaya.jpg', 1, 8, 3, 'ambient', 1, 5, 4.75, 8),

-- Farmer 3 (Lakshmi)
(8, 3, 3, 'Raw Native Kangayam A2 Cow Milk', 'நாட்டுப் பசு A2 பசும்பால்', 'Pure, unprocessed, non-homogenized chilled whole milk delivered in eco glass bottles.', 'கலப்படமற்ற, தூய நாட்டு காங்கேயம் பசுவின் A2 பசும்பால்.', 'liter', '1 Liter', 85.00, '/assets/images/products/milk.jpg', 1, 3, 2, 'refrigerated', 1, 5, 5.00, 45),
(9, 3, 3, 'Traditional Bilona Desi Ghee', 'பாரம்பரிய பிலோனா நெய்', 'Cultured hand-churned grass-fed cow ghee with granular texture and divine aroma.', 'மண்பானையில் காய்ச்சி கடைந்த தூய நாட்டு பசு நெய் மணக்கும் நறுமணத்துடன்.', 'box', '500 ml Jar', 550.00, '/assets/images/products/ghee.jpg', 1, 48, 180, 'ambient', 1, 4, 4.98, 28),
(10, 3, 3, 'Raw Unprocessed Wild Forest Honey', 'தூய காட்டு மலைத்தேன்', '100% pure multi-floral raw honey ethically sourced from western ghats flora.', 'மேற்கு தொடர்ச்சி மலையிலிருந்து பெறப்பட்ட கலப்படமில்லாத சுத்தமான மலைத்தேன்.', 'box', '500 g Bottle', 390.00, '/assets/images/products/honey.jpg', 1, 24, 365, 'ambient', 1, 6, 4.92, 33),

-- Farmer 4 (Murugan)
(11, 4, 4, 'Ancient Black Rice (Karuppu Kavuni)', 'பாரம்பரிய கருப்பு கவுனி அரிசி', 'Antioxidant rich royal black rice used in ancient Tamil Siddha medicine and feasts.', 'நோய் எதிர்ப்பு சக்தி தரும் பாரம்பரிய மருத்துவ கருப்பு கவுனி அரிசி.', 'kg', '1 kg Pack', 160.00, '/assets/images/products/black-rice.jpg', 1, 72, 180, 'ambient', 1, 20, 4.95, 38),
(12, 4, 4, 'Mappillai Samba Strength Rice', 'மாப்பிள்ளை சம்பா அரிசி', 'Nutrient-dense red heritage rice known for physical stamina, low glycemic index and fiber.', 'உடலுக்கு பலம் தரும் பாரம்பரிய மாப்பிள்ளை சம்பா சிகப்பு அரிசி.', 'kg', '1 kg Pack', 120.00, '/assets/images/products/red-rice.jpg', 1, 72, 180, 'ambient', 1, 20, 4.90, 24),
(13, 4, 4, 'Cold-Pressed Groundnut Oil (Marachekku Kadalai Ennai)', 'மரச்செக்கு கடலை எண்ணெய்', 'Wood-pressed unfiltered native groundnut oil retaining natural aromas and nutrients.', 'பாரம்பரிய மரச்செக்கில் ஆட்டப்பட்ட தூய கடலை எண்ணெய்.', 'liter', '1 Liter Tin', 280.00, '/assets/images/products/groundnut-oil.jpg', 1, 48, 120, 'ambient', 1, 10, 4.88, 19),

-- Additional Diverse Produce
(14, 1, 5, 'Fresh Coriander & Mint Leaves Combo', 'கொத்தமல்லி & புதினா கட்டு', 'Crisp hydro-rinsed fresh herbs bundle harvested minutes before dispatch.', 'மணம் வீசும் புதிய கொத்தமல்லி மற்றும் புதினா கட்டுகள்.', 'bunch', '1 Large Combo Bunch', 25.00, '/assets/images/products/mint-coriander.jpg', 1, 4, 3, 'cool_dry', 1, 10, 4.80, 15),
(15, 2, 2, 'Pollachi Sweet Tender Coconuts (Sevvila Neer)', 'பொள்ளாச்சி செவ்விளநீர்', 'Naturally electrolyte-rich sweet water tender coconuts directly plucked from tall palms.', 'சுவையான மற்றும் குளிர்ச்சியான இயற்கை செவ்விளநீர்.', 'piece', '1 Tender Coconut', 45.00, '/assets/images/products/tender-coconut.jpg', 1, 8, 7, 'ambient', 1, 12, 4.96, 42);

-- 11. Daily Availability Records (Dynamic pricing & real-time stock for Today)
INSERT INTO product_daily_availability (product_id, availability_date, daily_price, available_qty, remaining_qty, is_available, harvest_time_notes, harvest_time_notes_ta) VALUES
(1, CURDATE(), 42.00, 50.00, 38.00, 1, 'Plucked 6:00 AM Today', 'இன்று காலை 6 மணிக்கு பறிக்கப்பட்டது'),
(2, CURDATE(), 28.00, 30.00, 22.00, 1, 'Plucked 6:30 AM Today', 'இன்று காலை 6:30 மணிக்கு பறிக்கப்பட்டது'),
(3, CURDATE(), 72.00, 80.00, 65.00, 1, 'Fresh Red Soil Lot', 'புதிய செம்மண் இருப்பு'),
(4, CURDATE(), 58.00, 25.00, 21.00, 1, 'Fresh Rhizomes', 'புதிய விரலி மஞ்சள்'),
(5, CURDATE(), 175.00, 40.00, 26.00, 1, 'Tree-ripened batch', 'மரப்பழுத்த புதிய சரக்கு'),
(6, CURDATE(), 60.00, 35.00, 29.00, 1, 'Picked 7:00 AM', 'இன்று காலை 7 மணிக்கு பறிக்கப்பட்டது'),
(7, CURDATE(), 48.00, 20.00, 14.00, 1, 'Fresh Tree Ripened', 'மரக்கனிந்த புதிய பப்பாளி'),
(8, CURDATE(), 85.00, 40.00, 18.00, 1, 'Morning Milking Chilled 4°C', 'காலை கறந்த குளிர்ந்த பால்'),
(9, CURDATE(), 540.00, 20.00, 16.00, 1, 'Fresh Batch Bilona', 'புதிய பிலோனா நெய்'),
(10, CURDATE(), 380.00, 30.00, 25.00, 1, 'Pure Forest Extract', 'சுத்தமான மலைத்தேன்'),
(11, CURDATE(), 155.00, 100.00, 88.00, 1, 'Freshly Milled', 'புதிய அரைப்பு'),
(12, CURDATE(), 115.00, 100.00, 92.00, 1, 'Freshly Milled', 'புதிய அரைப்பு'),
(13, CURDATE(), 275.00, 50.00, 44.00, 1, 'Cold-pressed this week', 'இந்த வாரம் மரச்செக்கில் ஆட்டப்பட்டது'),
(14, CURDATE(), 22.00, 60.00, 41.00, 1, 'Cut 5:30 AM Today', 'இன்று விடியற்காலை வெட்டப்பட்டது'),
(15, CURDATE(), 42.00, 75.00, 52.00, 1, 'Plucked Fresh from Palm', 'மரத்திலிருந்து புதிதாக வெட்டப்பட்டது');

-- 12. Sample Multi-Farmer Orders & Deliveries
-- Order 1: Home Delivery (Multi-farmer order from Selvam + Arumugam)
INSERT INTO orders (id, order_number, customer_id, fulfillment_type, delivery_address, delivery_city, delivery_pincode, delivery_latitude, delivery_longitude, delivery_instructions, total_products_amount, delivery_fee, platform_fee, tax_amount, total_amount, payment_method, payment_status, order_status, created_at) VALUES
(1, 'AG-ORD-2026-001', 1, 'home_delivery', 'Flat 4B, Emerald Heights, Race Course Road', 'Coimbatore', '641018', 11.0018, 76.9629, 'Ring door bell and leave at front door security.', 434.00, 35.00, 10.00, 0.00, 479.00, 'online_card_upi', 'paid', 'out_for_delivery', DATE_SUB(NOW(), INTERVAL 2 HOUR)),
(2, 'AG-ORD-2026-002', 2, 'self_pickup', 'Farm Direct Self Pickup', 'Salem', '636453', 11.7583, 77.9261, 'Customer will arrive by 4:00 PM in White Swift.', 350.00, 0.00, 0.00, 0.00, 350.00, 'direct_farmer_pickup', 'pending', 'ready_for_pickup', DATE_SUB(NOW(), INTERVAL 4 HOUR));

-- Farmer Sub Orders for Order 1 (Farmer 1: Selvam, Farmer 2: Arumugam)
INSERT INTO farmer_orders (id, sub_order_number, order_id, farmer_id, subtotal_products, agriva_commission_pct, agriva_commission_amount, farmer_net_earnings, status, pickup_pin, packed_at, created_at) VALUES
(1, 'AG-SUB-001-F1', 1, 1, 84.00, 5.00, 4.20, 79.80, 'packed', '4821', DATE_SUB(NOW(), INTERVAL 90 MINUTE), DATE_SUB(NOW(), INTERVAL 2 HOUR)),
(2, 'AG-SUB-001-F2', 1, 2, 350.00, 5.00, 17.50, 332.50, 'packed', '9102', DATE_SUB(NOW(), INTERVAL 80 MINUTE), DATE_SUB(NOW(), INTERVAL 2 HOUR));

-- Farmer Sub Order for Order 2 (Farmer 2: Arumugam - Self Pickup)
INSERT INTO farmer_orders (id, sub_order_number, order_id, farmer_id, subtotal_products, agriva_commission_pct, agriva_commission_amount, farmer_net_earnings, status, pickup_pin, scheduled_pickup_time, created_at) VALUES
(3, 'AG-SUB-002-F2', 2, 2, 350.00, 5.00, 17.50, 332.50, 'ready_for_pickup', '6621', DATE_ADD(NOW(), INTERVAL 1 HOUR), DATE_SUB(NOW(), INTERVAL 4 HOUR));

-- Order Items
INSERT INTO order_items (farmer_order_id, product_id, product_title_en, product_title_ta, unit, unit_price, quantity, item_subtotal) VALUES
(1, 1, 'Organic Country Tomatoes (Naatu Thakkali)', 'நாட்டுத் தக்காளி', 'kg', 42.00, 2.00, 84.00),
(2, 5, 'Carbide-Free Alphonso Mangoes', 'இயற்கை அல்போன்சா மாம்பழம்', 'kg', 175.00, 2.00, 350.00),
(3, 5, 'Carbide-Free Alphonso Mangoes', 'இயற்கை அல்போன்சா மாம்பழம்', 'kg', 175.00, 2.00, 350.00);

-- Deliveries
INSERT INTO deliveries (id, order_id, delivery_partner_id, delivery_status, estimated_distance_km, partner_fee_payout, delivery_handover_otp, assigned_at, accepted_at, picked_up_at, created_at) VALUES
(1, 1, 1, 'out_for_delivery', 6.2, 45.00, '7392', DATE_SUB(NOW(), INTERVAL 85 MINUTE), DATE_SUB(NOW(), INTERVAL 80 MINUTE), DATE_SUB(NOW(), INTERVAL 40 MINUTE), DATE_SUB(NOW(), INTERVAL 2 HOUR));

INSERT INTO delivery_assignments (id, delivery_id, delivery_partner_id, status, offer_expires_at, responded_at) VALUES
(1, 1, 1, 'accepted', DATE_SUB(NOW(), INTERVAL 75 MINUTE), DATE_SUB(NOW(), INTERVAL 80 MINUTE));

-- Payments
INSERT INTO payments (id, order_id, transaction_reference, payment_channel, amount, status, paid_at) VALUES
(1, 1, 'TXN_AGR_2026_994812', 'gateway_simulated', 479.00, 'successful', DATE_SUB(NOW(), INTERVAL 2 HOUR)),
(2, 2, 'TXN_AGR_PICKUP_CASH', 'direct_farmer_cash_upi', 350.00, 'initiated', NULL);

-- Settlements
INSERT INTO settlements (id, farmer_order_id, farmer_id, gross_amount, platform_commission, net_payout, payout_method, status, notes) VALUES
(1, 1, 1, 84.00, 4.20, 79.80, 'upi', 'eligible_pending', 'Eligible upon customer delivery completion'),
(2, 2, 2, 350.00, 17.50, 332.50, 'bank_transfer', 'eligible_pending', 'Eligible upon customer delivery completion'),
(3, 3, 2, 350.00, 17.50, 332.50, 'direct_customer_cash', 'settled', 'Direct pickup transaction settled with farmer directly');

-- Reviews
INSERT INTO reviews (id, order_id, customer_id, farmer_id, product_id, rating, comment_en, comment_ta, is_verified_purchase, farmer_reply) VALUES
(1, 1, 1, 1, 1, 5, 'The tomatoes taste just like the ones from my grandmother village. Incredibly fresh and sweet-tangy!', 'என் பாட்டியின் கிராமத்து தக்காளியைப் போன்ற அருமையான புளிப்புச் சுவை. மிகவும் புதியதாக இருந்தது!', 1, 'Thank you sister! We harvest them fresh each sunrise.'),
(2, 1, 1, 2, 5, 5, 'Pure heavenly aroma without any chemicals. Delivered in perfect condition.', 'ரசாயனமில்லாத தூய இயற்கை மாம்பழங்கள். சுவை அற்புதம்!', 1, 'Glad you loved the Alphonso sweetness!');

-- In-App Notifications
INSERT INTO notifications (user_id, type, title_en, title_ta, message_en, message_ta, action_link, is_read) VALUES
(13, 'order_status', 'Order Out for Delivery! 🚚', 'ஆர்டர் டெலிவரிக்கு புறப்பட்டது! 🚚', 'Your fresh farm harvest for Order #AG-ORD-2026-001 is on the way. Share OTP 7392 at delivery.', 'உங்கள் ஆர்டர் #AG-ORD-2026-001 புறப்பட்டது. பெறும்போது OTP 7392 பகிரவும்.', '/orders/1', 0),
(6, 'new_order', 'New Order Received! 🌾', 'புதிய ஆர்டர் வந்துள்ளது! 🌾', 'New Sub-order #AG-SUB-001-F1 has been packed for delivery partner pickup.', 'துணை ஆர்டர் #AG-SUB-001-F1 பேக் செய்யப்பட்டுள்ளது.', '/farmer/orders', 1),
(10, 'delivery_assigned', 'Trip Active: Delivery to Race Course', 'பயணம் தொடங்கியது: ரேஸ் கோர்ஸ் டெலிவரி', 'Order #AG-ORD-2026-001 is in transit. Collect OTP from customer on handover.', 'ஆர்டர் #AG-ORD-2026-001 வழியில் உள்ளது. டெலிவரி செய்யும்போது OTP பெறவும்.', '/delivery/tasks', 0),
(1, 'system_alert', 'Daily Revenue Milestone Reached', 'தினசரி வருவாய் இலக்கு எட்டப்பட்டது', 'AGRIVA recorded fresh orders worth ₹829 today across 4 farms.', 'இன்று 4 பண்ணைகளில் ₹829 மதிப்புள்ள புதிய ஆர்டர்கள் பதிவு செய்யப்பட்டுள்ளன.', '/admin/dashboard', 0);

-- Audit Logs
INSERT INTO audit_logs (user_id, action_type, entity_name, entity_id, details_json, ip_address) VALUES
(1, 'SYSTEM_INIT', 'system', NULL, '{"event":"AGRIVA Platform seed data initialized","version":"1.0.0"}', '127.0.0.1'),
(6, 'DAILY_AVAILABILITY_UPDATE', 'product_daily_availability', 1, '{"product_id":1,"new_price":42.00,"stock":50.0}', '127.0.0.1'),
(13, 'ORDER_PLACED', 'orders', 1, '{"total":479.00,"fulfillment":"home_delivery"}', '127.0.0.1');

-- System Settings
INSERT INTO system_settings (setting_key, setting_value, description) VALUES
('platform_name', 'AGRIVA Marketplace', 'Public platform name'),
('platform_commission_pct', '5.0', 'Platform commission percentage from farmer sales'),
('base_delivery_fee', '35.00', 'Base delivery charge for first 3 km'),
('delivery_fee_per_km', '7.00', 'Delivery fee per additional km'),
('delivery_partner_share_pct', '80.0', 'Percentage of delivery fee distributed to partner'),
('min_order_amount', '50.00', 'Minimum cart value for checkout'),
('support_phone', '+91 800 424 7482', 'Customer and Farmer helpline'),
('support_email', 'care@agriva.com', 'Helpline email'),
('currency_symbol', '₹', 'Display currency symbol');

SET FOREIGN_KEY_CHECKS = 1;
