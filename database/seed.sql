-- =====================================================================
-- Docket — demo seed data (import AFTER schema.sql)
-- Demo logins: see README.md  (admin@docket.app / admin123 ;  all others / demo1234)
-- =====================================================================
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

INSERT INTO settings (skey, svalue) VALUES
('site_name','Docket'),('allow_registration','1'),('require_job_approval','0'),('support_email','support@docket.local'),('maintenance_notice','');

INSERT INTO categories (id,name,slug,accent,sort_order,is_active,created_at) VALUES
(1,'Web & App Development','web-app-development','var(--teal)',1,1,(UTC_TIMESTAMP() - INTERVAL 86400 MINUTE)),
(2,'Design & Creative','design-creative','var(--gold-dark)',2,1,(UTC_TIMESTAMP() - INTERVAL 86400 MINUTE)),
(3,'Writing & Translation','writing-translation','var(--coral)',3,1,(UTC_TIMESTAMP() - INTERVAL 86400 MINUTE)),
(4,'Marketing & Growth','marketing-growth','var(--blue)',4,1,(UTC_TIMESTAMP() - INTERVAL 86400 MINUTE)),
(5,'Video & Animation','video-animation','var(--violet)',5,1,(UTC_TIMESTAMP() - INTERVAL 86400 MINUTE)),
(6,'Admin & Support','admin-support','var(--teal-dark)',6,1,(UTC_TIMESTAMP() - INTERVAL 86400 MINUTE));

INSERT INTO users (id,name,email,password_hash,role,status,email_verified_at,phone_verified,id_verified,payment_verified,onboarded,created_at) VALUES
(1,'Docket Admin','admin@docket.app','$2y$10$oC6Eprri2gp8PIvHFymZDuv0uylDY00WZcb8UMvQux/TmMveaK/BW','admin','active',(UTC_TIMESTAMP() - INTERVAL 72000 MINUTE),0,1,1,1,(UTC_TIMESTAMP() - INTERVAL 84960 MINUTE)),
(2,'Priya Nandakumar','client@docket.app','$2y$10$5XxrZFefi3tw.acCzvjbUuFw6.EXnFxZW00j7FTbxoxrMVo/ztWjm','client','active',(UTC_TIMESTAMP() - INTERVAL 72000 MINUTE),1,1,1,1,(UTC_TIMESTAMP() - INTERVAL 83520 MINUTE)),
(3,'Marcus Toussaint','marcus@brightloop.io','$2y$10$5XxrZFefi3tw.acCzvjbUuFw6.EXnFxZW00j7FTbxoxrMVo/ztWjm','client','active',(UTC_TIMESTAMP() - INTERVAL 72000 MINUTE),0,1,1,1,(UTC_TIMESTAMP() - INTERVAL 82080 MINUTE)),
(4,'Rehan Kanwal','freelancer@docket.app','$2y$10$5XxrZFefi3tw.acCzvjbUuFw6.EXnFxZW00j7FTbxoxrMVo/ztWjm','freelancer','active',(UTC_TIMESTAMP() - INTERVAL 72000 MINUTE),0,1,0,1,(UTC_TIMESTAMP() - INTERVAL 80640 MINUTE)),
(5,'Tariq Alavi','tariq@example.com','$2y$10$5XxrZFefi3tw.acCzvjbUuFw6.EXnFxZW00j7FTbxoxrMVo/ztWjm','freelancer','active',(UTC_TIMESTAMP() - INTERVAL 72000 MINUTE),0,1,0,1,(UTC_TIMESTAMP() - INTERVAL 79200 MINUTE)),
(6,'Sasha Meadows','sasha@example.com','$2y$10$5XxrZFefi3tw.acCzvjbUuFw6.EXnFxZW00j7FTbxoxrMVo/ztWjm','freelancer','active',(UTC_TIMESTAMP() - INTERVAL 72000 MINUTE),0,1,0,1,(UTC_TIMESTAMP() - INTERVAL 77760 MINUTE)),
(7,'Junior Okafor','junior@example.com','$2y$10$5XxrZFefi3tw.acCzvjbUuFw6.EXnFxZW00j7FTbxoxrMVo/ztWjm','freelancer','active',(UTC_TIMESTAMP() - INTERVAL 72000 MINUTE),0,1,0,1,(UTC_TIMESTAMP() - INTERVAL 76320 MINUTE)),
(8,'Amara Osei','amara@example.com','$2y$10$5XxrZFefi3tw.acCzvjbUuFw6.EXnFxZW00j7FTbxoxrMVo/ztWjm','freelancer','active',(UTC_TIMESTAMP() - INTERVAL 72000 MINUTE),0,1,0,1,(UTC_TIMESTAMP() - INTERVAL 74880 MINUTE));

INSERT INTO user_profiles (user_id,title,bio,hourly_rate,experience_level,location,availability,languages,response_time,certifications,education,company,logo_initials,industry,company_description,website,hiring_preference) VALUES
(1,NULL,NULL,NULL,'Intermediate',NULL,NULL,NULL,NULL,NULL,NULL,'Docket','DA','Marketplace','Platform administration.',NULL,NULL),
(2,NULL,NULL,NULL,'Intermediate','Austin, TX',NULL,NULL,NULL,NULL,NULL,'Nandakumar Studio','NS','Design & Branding','A small brand & product studio working with early-stage startups.','https://nandakumarstudio.example','Ongoing help, 1-2 active projects at a time'),
(3,NULL,NULL,NULL,'Intermediate','Remote',NULL,NULL,NULL,NULL,NULL,'BrightLoop','BL','Software','Seed-stage SaaS for logistics teams.','https://brightloop.example','One-off projects'),
(4,'Product Designer','I design clean, usable interfaces for early-stage products — from first wireframe to a design system your team can actually maintain.',38,'Expert','Lahore, Pakistan','More than 30 hrs/week','English, Urdu','Usually responds within a few hours','Google UX Design Certificate','[{"school":"NCA Lahore","degree":"BDes, Communication Design","year":"2016"}]',NULL,NULL,NULL,NULL,NULL,NULL),
(5,'Full-Stack Developer','Full-stack engineer who is comfortable inheriting messy legacy codebases and shipping features without breaking prod.',45,'Expert','Toronto, Canada','20-30 hrs/week','English, Persian','Usually responds within a day',NULL,'[{"school":"University of Toronto","degree":"BSc Computer Science","year":"2015"}]',NULL,NULL,NULL,NULL,NULL,NULL),
(6,'Copywriter','I write website copy, email sequences and product content that sounds like a person, not a brand deck.',30,'Intermediate','Manchester, UK','20-30 hrs/week','English','Usually responds within a few hours','HubSpot Content Marketing','[]',NULL,NULL,NULL,NULL,NULL,NULL),
(7,'Video Editor','Fast turnaround editing for product demos, social ads and founder talking-head content.',25,'Intermediate','Lagos, Nigeria','More than 30 hrs/week','English, Igbo','Usually responds within a day',NULL,'[]',NULL,NULL,NULL,NULL,NULL,NULL),
(8,'Growth Marketer','Funnel audits, lifecycle email and paid-social experiments for B2B SaaS. I leave you with a prioritised roadmap, not a slide deck.',42,'Expert','Accra, Ghana','Less than 10 hrs/week','English, Twi','Usually responds within a day','Google Analytics Certified','[]',NULL,NULL,NULL,NULL,NULL,NULL);

INSERT INTO skills (id,name,slug) VALUES
(1,'UI Design','ui-design'),
(2,'Figma','figma'),
(3,'Design Systems','design-systems'),
(4,'Prototyping','prototyping'),
(5,'User Research','user-research'),
(6,'React','react'),
(7,'Node.js','nodejs'),
(8,'PostgreSQL','postgresql'),
(9,'AWS','aws'),
(10,'TypeScript','typescript'),
(11,'PHP','php'),
(12,'MySQL','mysql'),
(13,'Web Copy','web-copy'),
(14,'Email Marketing','email-marketing'),
(15,'SEO Writing','seo-writing'),
(16,'Brand Voice','brand-voice'),
(17,'Premiere Pro','premiere-pro'),
(18,'After Effects','after-effects'),
(19,'Motion Graphics','motion-graphics'),
(20,'Color Grading','color-grading'),
(21,'Growth Strategy','growth-strategy'),
(22,'Analytics','analytics'),
(23,'Paid Social','paid-social'),
(24,'Lifecycle Email','lifecycle-email'),
(25,'Shopify','shopify'),
(26,'Content Strategy','content-strategy'),
(27,'WordPress','wordpress'),
(28,'Branding','branding'),
(29,'Copywriting','copywriting'),
(30,'Video Editing','video-editing');

INSERT INTO user_skills (user_id,skill_id) VALUES
(4,1),(4,2),(4,3),(4,4),(4,5),(5,6),(5,7),(5,8),(5,9),(5,10),(5,11),(5,12),(6,13),(6,14),(6,15),(6,16),(6,29),(7,17),(7,18),(7,19),(7,20),(7,30),(8,21),(8,22),(8,23),(8,24),(8,26);

INSERT INTO portfolio_items (id,user_id,title,description,project_url,file_id,created_at) VALUES
(1,4,'Fintech onboarding redesign','Cut signup drop-off by simplifying an 11-step KYC flow to 4.','https://example.com/case-study-fintech',NULL,(UTC_TIMESTAMP() - INTERVAL 57600 MINUTE)),
(2,4,'B2B dashboard design system','Built a 60-component Figma library adopted across 3 product teams.',NULL,NULL,(UTC_TIMESTAMP() - INTERVAL 50400 MINUTE)),
(3,5,'Logistics platform API rebuild','Migrated a monolith to services, cut p95 latency by 60%.','https://example.com/api-rebuild',NULL,(UTC_TIMESTAMP() - INTERVAL 43200 MINUTE)),
(4,6,'SaaS homepage rewrite','Rewrote a homepage that doubled demo signups over 6 weeks.',NULL,NULL,(UTC_TIMESTAMP() - INTERVAL 40320 MINUTE)),
(5,7,'Series A launch video','Turned around a 90-second launch video in 48 hours.','https://example.com/launch-video',NULL,(UTC_TIMESTAMP() - INTERVAL 36000 MINUTE)),
(6,8,'B2B funnel audit','Found three leaks in a trial-to-paid funnel; conversion rose 22% in a quarter.',NULL,NULL,(UTC_TIMESTAMP() - INTERVAL 28800 MINUTE));

INSERT INTO jobs (id,client_id,category_id,subcategory,title,description,budget_type,budget_min,budget_max,duration_estimate,experience_level,deadline,location_type,urgency,nda,status,created_at) VALUES
(1,2,2,'Web Design','Redesign a 6-page marketing site','We need our marketing site redesigned to match a new brand system — homepage, pricing, product, about, blog index and contact. You will receive our brand guidelines and current Figma file. Deliver responsive designs for desktop and mobile, plus a handoff-ready component sheet.','fixed',700,850,'2 to 4 weeks','Intermediate',(CURDATE() + INTERVAL 30 DAY),'remote','standard',0,'open',(UTC_TIMESTAMP() - INTERVAL 120 MINUTE)),
(2,3,1,'Backend','Fix performance issues on Node.js API','Our main API has grown slow under load. Looking for someone to profile it, fix the worst bottlenecks (we suspect N+1 queries and missing indexes), and leave us with a short write-up of what changed and what to monitor.','fixed',1200,1800,'2 to 4 weeks','Expert',(CURDATE() + INTERVAL 21 DAY),'remote','urgent',0,'open',(UTC_TIMESTAMP() - INTERVAL 1560 MINUTE)),
(3,2,3,'Blogging','Weekly blog posts on design systems','Looking for an ongoing writer to produce one 900-1200 word blog post per week about design systems, component libraries and design ops. Needs to be accurate enough for a practitioner audience.','hourly',25,35,'3 to 6 months','Intermediate',NULL,'remote','standard',0,'open',(UTC_TIMESTAMP() - INTERVAL 3000 MINUTE)),
(4,3,5,'Promo Video','Launch video for Series A announcement','We are announcing our Series A and want a 60-90 second video using existing founder footage, product screen recordings and simple motion graphics. Brand colours and logo provided.','fixed',600,900,'1 to 2 weeks','Intermediate',(CURDATE() + INTERVAL 14 DAY),'remote','urgent',0,'open',(UTC_TIMESTAMP() - INTERVAL 4440 MINUTE)),
(5,2,2,'Design Systems','Design system component library in Figma','We have inconsistent components across three products. Need a proper Figma component library with tokens, variants, documentation and a short contribution guide for our team.','fixed',1800,2400,'1 to 3 months','Expert',(CURDATE() + INTERVAL 45 DAY),'remote','standard',0,'open',(UTC_TIMESTAMP() - INTERVAL 5880 MINUTE)),
(6,3,4,'Growth Strategy','Growth marketing audit + roadmap','Need an experienced growth marketer to audit our current funnel and give us a prioritised 90-day roadmap with expected impact per initiative.','fixed',900,1200,'2 to 4 weeks','Expert',(CURDATE() + INTERVAL 28 DAY),'remote','standard',0,'open',(UTC_TIMESTAMP() - INTERVAL 7320 MINUTE)),
(7,2,2,'UX','New client onboarding flow','Design and prototype a new onboarding flow for our web app, including empty states, error states and a clickable prototype.','fixed',1200,1500,'2 to 4 weeks','Intermediate',(CURDATE() + INTERVAL 20 DAY),'remote','standard',0,'in_progress',(UTC_TIMESTAMP() - INTERVAL 34680 MINUTE)),
(8,3,3,'Web Copy','Homepage copy rewrite','Rewrite our homepage copy to be clearer about what we actually do.','fixed',400,500,'Less than 1 week','Intermediate',NULL,'remote','standard',0,'completed',(UTC_TIMESTAMP() - INTERVAL 57720 MINUTE)),
(9,3,1,'E-commerce','Shopify store build','Build a Shopify store from our existing Figma design: product pages, collections, cart, and a custom theme section for lookbooks.','fixed',900,1200,'2 to 4 weeks','Intermediate',(CURDATE() + INTERVAL 25 DAY),'remote','standard',0,'open',(UTC_TIMESTAMP() - INTERVAL 1560 MINUTE)),
(10,2,4,'SEO','SEO audit for SaaS','Technical and content SEO audit for a B2B SaaS site (about 120 pages). Deliver a prioritised fix list.','fixed',250,300,'1 to 2 weeks','Intermediate',(CURDATE() + INTERVAL 10 DAY),'remote','standard',0,'open',(UTC_TIMESTAMP() - INTERVAL 3000 MINUTE)),
(11,2,3,'Web Copy','Product update emails (draft)','Draft brief for quarterly product update emails — not yet published.','fixed',200,300,'Less than 1 week','Entry',NULL,'remote','standard',0,'draft',(UTC_TIMESTAMP() - INTERVAL 120 MINUTE));

INSERT INTO job_skills (job_id,skill_id) VALUES
(1,1),(1,2),(1,4),(2,7),(2,8),(2,9),(3,15),(3,26),(3,13),(4,17),(4,18),(4,19),(5,2),(5,3),(5,1),(6,21),(6,22),(6,24),(7,2),(7,4),(7,1),(8,13),(8,16),(9,25),(9,2),(10,22),(10,15),(11,14);

INSERT INTO job_applications (id,job_id,freelancer_id,cover_letter,proposed_rate,estimated_duration,portfolio_item_id,status,created_at) VALUES
(1,2,5,'I have rebuilt three Node APIs for scale in the last two years, most recently cutting p95 latency 60% on a logistics platform. I would start with a profiling pass on your slowest endpoints and share findings within 48 hours before touching code.',1600,'3 weeks',NULL,'pending',(UTC_TIMESTAMP() - INTERVAL 3060 MINUTE)),
(2,7,4,'This is very close to the onboarding redesign I did for a fintech client — happy to share the before/after in our first call.',1500,'3 weeks',2,'accepted',(UTC_TIMESTAMP() - INTERVAL 33300 MINUTE)),
(3,8,6,'I rewrote a very similar SaaS homepage last quarter and doubled demo signups within six weeks — happy to walk through that case.',500,'5 days',NULL,'accepted',(UTC_TIMESTAMP() - INTERVAL 56340 MINUTE)),
(4,1,4,'Your brand system maps well onto a component-first approach. I''d deliver the six pages in two rounds with a handoff sheet. Recent relevant work: the B2B dashboard design system.',800,'3 weeks',2,'shortlisted',(UTC_TIMESTAMP() - INTERVAL 180 MINUTE)),
(5,6,8,'I run funnel audits for B2B SaaS teams and always finish with a ranked 90-day roadmap, including expected impact and effort for each initiative.',1100,'3 weeks',NULL,'pending',(UTC_TIMESTAMP() - INTERVAL 1620 MINUTE)),
(6,4,7,'I turned around a very similar Series A launch video in 48 hours last quarter. I can start from your founder footage straight away.',750,'10 days',NULL,'pending',(UTC_TIMESTAMP() - INTERVAL 3060 MINUTE)),
(7,3,6,'I write accurate, practitioner-level content and have a process for weekly cadence. Happy to send two sample outlines before we start.',30,'Ongoing',NULL,'pending',(UTC_TIMESTAMP() - INTERVAL 1620 MINUTE)),
(8,5,4,'I''ve built component libraries with tokens and variants for three product teams. I''d propose three milestones: audit, core components, documentation.',2200,'6 weeks',2,'pending',(UTC_TIMESTAMP() - INTERVAL 4500 MINUTE));

INSERT INTO application_milestones (application_id,title,amount,sort_order) VALUES
(8,'Component audit & tokens',500,1),(8,'Core component library',1200,2),(8,'Documentation & handoff',500,3);

INSERT INTO contracts (id,job_id,application_id,client_id,freelancer_id,type,total_amount,start_date,end_date,status,terms,deliverables,created_at) VALUES
(1,7,2,2,4,'fixed',1500,(CURDATE() - INTERVAL 20 DAY),NULL,'active','Standard Docket fixed-price contract. Funds are held until each milestone is approved.','Figma wireframes
High-fidelity screens
Interactive prototype',(UTC_TIMESTAMP() - INTERVAL 28800 MINUTE)),
(2,8,3,3,6,'fixed',500,(CURDATE() - INTERVAL 35 DAY),(CURDATE() - INTERVAL 28 DAY),'completed','Standard Docket fixed-price contract. Funds are held until each milestone is approved.','Final homepage copy (Google Doc)
Two headline variants',(UTC_TIMESTAMP() - INTERVAL 51840 MINUTE));

INSERT INTO contract_milestones (id,contract_id,title,description,amount,due_date,status,submission_note,sort_order,funded_at,submitted_at,approved_at,released_at,created_at) VALUES
(1,1,'Wireframes & flow','Low-fidelity flows for all onboarding steps.',400,(CURDATE() - INTERVAL 12 DAY),'released','Wireframes shared in Figma, all 6 steps covered.',1,(UTC_TIMESTAMP() - INTERVAL 27360 MINUTE),(UTC_TIMESTAMP() - INTERVAL 20160 MINUTE),(UTC_TIMESTAMP() - INTERVAL 18720 MINUTE),(UTC_TIMESTAMP() - INTERVAL 18720 MINUTE),(UTC_TIMESTAMP() - INTERVAL 28800 MINUTE)),
(2,1,'High-fidelity screens','Pixel-ready screens for every step and state.',700,(CURDATE() + INTERVAL 2 DAY),'submitted','Uploaded high-fidelity screens for all 6 onboarding steps — see the Figma link in chat.',2,(UTC_TIMESTAMP() - INTERVAL 15840 MINUTE),(UTC_TIMESTAMP() - INTERVAL 180 MINUTE),NULL,NULL,(UTC_TIMESTAMP() - INTERVAL 28800 MINUTE)),
(3,1,'Prototype & handoff','Clickable prototype and developer handoff notes.',400,(CURDATE() + INTERVAL 12 DAY),'pending',NULL,3,NULL,NULL,NULL,NULL,(UTC_TIMESTAMP() - INTERVAL 28800 MINUTE)),
(4,2,'Homepage copy','Final homepage copy with two headline variants.',500,(CURDATE() - INTERVAL 30 DAY),'released','Final copy delivered as a Google Doc with two headline variants.',1,(UTC_TIMESTAMP() - INTERVAL 50400 MINUTE),(UTC_TIMESTAMP() - INTERVAL 44640 MINUTE),(UTC_TIMESTAMP() - INTERVAL 43200 MINUTE),(UTC_TIMESTAMP() - INTERVAL 43200 MINUTE),(UTC_TIMESTAMP() - INTERVAL 51840 MINUTE));

INSERT INTO transactions (user_id,contract_id,milestone_id,type,gross,fee,net,note,created_at) VALUES
(2,1,1,'escrow_fund',400,0,400,'Funded milestone: Wireframes & flow',(UTC_TIMESTAMP() - INTERVAL 27360 MINUTE)),
(4,1,1,'release',400,60,340,'Released: Wireframes & flow (15% service fee)',(UTC_TIMESTAMP() - INTERVAL 18720 MINUTE)),
(2,1,2,'escrow_fund',700,0,700,'Funded milestone: High-fidelity screens',(UTC_TIMESTAMP() - INTERVAL 15840 MINUTE)),
(3,2,4,'escrow_fund',500,0,500,'Funded milestone: Homepage copy',(UTC_TIMESTAMP() - INTERVAL 50400 MINUTE)),
(6,2,4,'release',500,75,425,'Released: Homepage copy (15% service fee)',(UTC_TIMESTAMP() - INTERVAL 43200 MINUTE)),
(6,NULL,NULL,'withdrawal',200,0,200,'Withdrawal to bank (simulated)',(UTC_TIMESTAMP() - INTERVAL 28800 MINUTE));

INSERT INTO reviews (contract_id,reviewer_id,reviewee_id,rating,rating_communication,rating_quality,rating_timeliness,rating_professionalism,comment,created_at) VALUES
(2,3,6,4.75,5,5,4,5,'Sasha turned this around fast and the copy actually sounds like us. Would hire again.',(UTC_TIMESTAMP() - INTERVAL 40320 MINUTE)),
(2,6,3,5.00,5,5,5,5,'Clear brief, quick feedback and prompt payment. A pleasure to work with.',(UTC_TIMESTAMP() - INTERVAL 38880 MINUTE));

INSERT INTO conversations (id,job_id,created_by,pair_key,last_message_at,created_at) VALUES
(1,7,2,'2-4',(UTC_TIMESTAMP() - INTERVAL 60 MINUTE),(UTC_TIMESTAMP() - INTERVAL 28800 MINUTE)),(2,8,3,'3-6',(UTC_TIMESTAMP() - INTERVAL 43200 MINUTE),(UTC_TIMESTAMP() - INTERVAL 51840 MINUTE));
INSERT INTO conversation_members (conversation_id,user_id,joined_at) VALUES (1,2,(UTC_TIMESTAMP() - INTERVAL 28800 MINUTE)),(1,4,(UTC_TIMESTAMP() - INTERVAL 28800 MINUTE)),(2,3,(UTC_TIMESTAMP() - INTERVAL 51840 MINUTE)),(2,6,(UTC_TIMESTAMP() - INTERVAL 51840 MINUTE));
INSERT INTO messages (conversation_id,sender_id,body,read_at,created_at) VALUES
(1,2,'Hi Rehan — excited to get started. Could you share rough timing for the wireframes?',(UTC_TIMESTAMP() - INTERVAL 27360 MINUTE),(UTC_TIMESTAMP() - INTERVAL 28800 MINUTE)),
(1,4,'Happy to. I can have first-pass wireframes to you by Thursday.',(UTC_TIMESTAMP() - INTERVAL 27360 MINUTE),(UTC_TIMESTAMP() - INTERVAL 28080 MINUTE)),
(1,4,'Sounds great — sending the high-fidelity screens today.',NULL,(UTC_TIMESTAMP() - INTERVAL 60 MINUTE)),
(2,3,'Thanks Sasha, the final copy looks great.',(UTC_TIMESTAMP() - INTERVAL 43200 MINUTE),(UTC_TIMESTAMP() - INTERVAL 43260 MINUTE)),
(2,6,'Glad to hear it! Ping me if you need any tweaks.',(UTC_TIMESTAMP() - INTERVAL 43200 MINUTE),(UTC_TIMESTAMP() - INTERVAL 43200 MINUTE));

INSERT INTO notifications (user_id,type,body,link,is_read,created_at) VALUES
(2,'milestone_submitted','Rehan Kanwal submitted work for "High-fidelity screens".','pages/contract-details.php?id=1',0,(UTC_TIMESTAMP() - INTERVAL 180 MINUTE)),
(2,'application','Rehan Kanwal applied to "Redesign a 6-page marketing site".','pages/job-applications.php?job=1',0,(UTC_TIMESTAMP() - INTERVAL 180 MINUTE)),
(2,'message','Rehan Kanwal sent you a message.','pages/messages.php?c=1',0,(UTC_TIMESTAMP() - INTERVAL 60 MINUTE)),
(2,'application','Rehan Kanwal applied to "Design system component library in Figma".','pages/job-applications.php?job=5',0,(UTC_TIMESTAMP() - INTERVAL 4320 MINUTE)),
(3,'application','Tariq Alavi applied to "Fix performance issues on Node.js API".','pages/job-applications.php?job=2',0,(UTC_TIMESTAMP() - INTERVAL 2880 MINUTE)),
(3,'application','Junior Okafor applied to "Launch video for Series A announcement".','pages/job-applications.php?job=4',0,(UTC_TIMESTAMP() - INTERVAL 2880 MINUTE)),
(4,'milestone_released','Priya released payment for "Wireframes & flow" — $340 after service fee.','pages/payments.php',1,(UTC_TIMESTAMP() - INTERVAL 18720 MINUTE)),
(4,'application_shortlisted','Your application for "Redesign a 6-page marketing site" was shortlisted.','pages/applications.php',0,(UTC_TIMESTAMP() - INTERVAL 1440 MINUTE)),
(6,'review','Marcus Toussaint left you a review.','pages/freelancer-profile.php?id=6',1,(UTC_TIMESTAMP() - INTERVAL 40320 MINUTE));

INSERT INTO saved_jobs (user_id,job_id,created_at) VALUES (4,2,(UTC_TIMESTAMP() - INTERVAL 1440 MINUTE)),(4,6,(UTC_TIMESTAMP() - INTERVAL 1440 MINUTE)),(5,5,(UTC_TIMESTAMP() - INTERVAL 2880 MINUTE));
INSERT INTO saved_freelancers (user_id,freelancer_id,created_at) VALUES (2,5,(UTC_TIMESTAMP() - INTERVAL 7200 MINUTE)),(3,4,(UTC_TIMESTAMP() - INTERVAL 5760 MINUTE)),(3,8,(UTC_TIMESTAMP() - INTERVAL 4320 MINUTE));
INSERT INTO reports (reporter_id,target_type,target_id,reason,details,status,created_at) VALUES (4,'job',10,'Misleading budget','The budget range looks too low for the described scope of work.','open',(UTC_TIMESTAMP() - INTERVAL 1440 MINUTE));
INSERT INTO support_requests (user_id,message,status,created_at) VALUES (5,'How do I get the ID verified badge on my profile?','open',(UTC_TIMESTAMP() - INTERVAL 2880 MINUTE));
INSERT INTO admin_logs (admin_id,action,target_type,target_id,details,ip,created_at) VALUES (1,'seed_install','system',NULL,'Demo data imported','127.0.0.1',(UTC_TIMESTAMP() - INTERVAL 60 MINUTE));

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- Phase 1 demo data: invitations, saved searches, review reply, change request
-- ---------------------------------------------------------------------
INSERT INTO job_invites (job_id, client_id, freelancer_id, message, status, created_at) VALUES
(9, 3, 5, 'Your Shopify and API work looks like exactly what we need. Would love a proposal!', 'pending', (UTC_TIMESTAMP() - INTERVAL 5 HOUR)),
(10, 2, 8, 'We liked your funnel audit case study — would you take a look at this SEO audit?', 'pending', (UTC_TIMESTAMP() - INTERVAL 1 DAY));
INSERT INTO saved_searches (user_id, name, skill, alerts_enabled, created_at) VALUES (4, 'Figma design jobs', 'Figma', 1, (UTC_TIMESTAMP() - INTERVAL 3 DAY));
INSERT INTO saved_searches (user_id, name, budget_type, min_budget, alerts_enabled, created_at) VALUES (4, 'Hourly work over $25', 'hourly', 25, 1, (UTC_TIMESTAMP() - INTERVAL 2 DAY));
UPDATE reviews SET reply = 'Thank you Marcus — a pleasure working with you. Happy to help again!', replied_at = (UTC_TIMESTAMP() - INTERVAL 27 DAY) WHERE id = 1;
INSERT INTO contract_change_requests (contract_id, milestone_id, requested_by, type, old_due_date, new_due_date, reason, status, created_at)
VALUES (1, 3, 4, 'deadline', (CURDATE() + INTERVAL 12 DAY), (CURDATE() + INTERVAL 19 DAY), 'The prototype needs one extra review round on your side; one more week keeps quality high.', 'pending', (UTC_TIMESTAMP() - INTERVAL 2 HOUR));
INSERT INTO notifications (user_id, type, body, link, is_read, created_at) VALUES
(5, 'invite', 'Marcus Toussaint invited you to apply to "Shopify store build".', 'pages/invitations.php', 0, (UTC_TIMESTAMP() - INTERVAL 5 HOUR)),
(8, 'invite', 'Priya Nandakumar invited you to apply to "SEO audit for SaaS".', 'pages/invitations.php', 0, (UTC_TIMESTAMP() - INTERVAL 1 DAY)),
(2, 'change_request', 'Rehan Kanwal requested a new deadline on "Prototype & handoff".', 'pages/contract-details.php?id=1', 0, (UTC_TIMESTAMP() - INTERVAL 2 HOUR));

-- ---------------------------------------------------------------------
-- Phase 2 demo data: skill tests, agency, referrals, hourly contract with time entries
-- ---------------------------------------------------------------------
INSERT INTO settings (skey, svalue) VALUES ('referral_bonus','10') ON DUPLICATE KEY UPDATE svalue = svalue;
UPDATE users SET referral_code = UPPER(SUBSTRING(MD5(CONCAT('docket-ref-', id)), 1, 8)) WHERE referral_code IS NULL;
UPDATE users SET last_seen_at = UTC_TIMESTAMP() WHERE id IN (2, 4);
INSERT INTO skill_tests (id,title,skill_name,description,pass_percent,time_limit_minutes,cooldown_days,is_active,created_at) VALUES (1,'Figma & UI design fundamentals','Figma','Components, Auto Layout, accessibility and design tokens.',70,10,7,1,UTC_TIMESTAMP());
INSERT INTO skill_test_questions (test_id,question,options,correct_index,sort_order) VALUES (1,'In Figma, which feature lets you build reusable UI elements that can have variants?','["Frames", "Components", "Plugins", "Prototypes"]',1,1);
INSERT INTO skill_test_questions (test_id,question,options,correct_index,sort_order) VALUES (1,'What does Auto Layout do?','["Exports assets automatically", "Automatically resizes and arranges content as it changes", "Converts designs to code", "Syncs a file with Git"]',1,2);
INSERT INTO skill_test_questions (test_id,question,options,correct_index,sort_order) VALUES (1,'What is the WCAG AA minimum contrast ratio for normal body text?','["2:1", "3:1", "4.5:1", "7:1"]',2,3);
INSERT INTO skill_test_questions (test_id,question,options,correct_index,sort_order) VALUES (1,'A design token is best described as…','["A named, reusable design value such as a colour or spacing size", "A paid Figma licence", "A prototype animation", "A type of vector tool"]',0,4);
INSERT INTO skill_test_questions (test_id,question,options,correct_index,sort_order) VALUES (1,'A good minimum touch-target size on mobile is about…','["16 × 16 px", "24 × 24 px", "44 × 44 px", "100 × 100 px"]',2,5);
INSERT INTO skill_tests (id,title,skill_name,description,pass_percent,time_limit_minutes,cooldown_days,is_active,created_at) VALUES (2,'JavaScript fundamentals','JavaScript','Core language behaviour every web developer should know.',70,10,7,1,UTC_TIMESTAMP());
INSERT INTO skill_test_questions (test_id,question,options,correct_index,sort_order) VALUES (2,'What does `typeof null` return?','["\\"null\\"", "\\"undefined\\"", "\\"object\\"", "\\"number\\""]',2,1);
INSERT INTO skill_test_questions (test_id,question,options,correct_index,sort_order) VALUES (2,'Which array method adds an element to the END of an array?','["pop()", "push()", "shift()", "unshift()"]',1,2);
INSERT INTO skill_test_questions (test_id,question,options,correct_index,sort_order) VALUES (2,'What is the difference between `===` and `==`?','["=== compares value and type without coercion", "=== is faster only", "== compares type only", "There is no difference"]',0,3);
INSERT INTO skill_test_questions (test_id,question,options,correct_index,sort_order) VALUES (2,'Which keyword declares a block-scoped variable that cannot be reassigned?','["var", "let", "const", "static"]',2,4);
INSERT INTO skill_test_questions (test_id,question,options,correct_index,sort_order) VALUES (2,'What does `Promise.all([...])` do?','["Resolves with the first promise to finish", "Resolves when all resolve, rejects if any rejects", "Runs the promises one after another", "Cancels all pending promises"]',1,5);
INSERT INTO skill_tests (id,title,skill_name,description,pass_percent,time_limit_minutes,cooldown_days,is_active,created_at) VALUES (3,'SQL basics','MySQL','Querying, joins and safe database access.',70,10,7,1,UTC_TIMESTAMP());
INSERT INTO skill_test_questions (test_id,question,options,correct_index,sort_order) VALUES (3,'Which clause filters rows BEFORE they are grouped?','["HAVING", "WHERE", "ORDER BY", "LIMIT"]',1,1);
INSERT INTO skill_test_questions (test_id,question,options,correct_index,sort_order) VALUES (3,'Which join returns every row from the left table even without a match on the right?','["INNER JOIN", "LEFT JOIN", "CROSS JOIN", "STRAIGHT_JOIN"]',1,2);
INSERT INTO skill_test_questions (test_id,question,options,correct_index,sort_order) VALUES (3,'What does COUNT(*) return?','["The sum of the id column", "The number of rows", "The number of columns", "The number of distinct values"]',1,3);
INSERT INTO skill_test_questions (test_id,question,options,correct_index,sort_order) VALUES (3,'What is the best defence against SQL injection?','["Escaping quotes by hand", "Hiding the database port", "Prepared statements with bound parameters", "Only using SELECT *"]',2,4);
INSERT INTO skill_test_questions (test_id,question,options,correct_index,sort_order) VALUES (3,'Which kind of index enforces that no two rows share a value?','["FULLTEXT", "UNIQUE", "SPATIAL", "Covering"]',1,5);
INSERT INTO skill_tests (id,title,skill_name,description,pass_percent,time_limit_minutes,cooldown_days,is_active,created_at) VALUES (4,'Copywriting & SEO basics','SEO Writing','Persuasive, search-friendly writing.',70,10,7,1,UTC_TIMESTAMP());
INSERT INTO skill_test_questions (test_id,question,options,correct_index,sort_order) VALUES (4,'What is a call to action (CTA)?','["A legal disclaimer", "A prompt that tells the reader what to do next", "A headline about pricing", "The footer navigation"]',1,1);
INSERT INTO skill_test_questions (test_id,question,options,correct_index,sort_order) VALUES (4,'About how long should a meta description be?','["About 20 characters", "About 50 characters", "About 150–160 characters", "About 500 characters"]',2,2);
INSERT INTO skill_test_questions (test_id,question,options,correct_index,sort_order) VALUES (4,'What does “search intent” mean?','["The number of searches per month", "The goal behind a user''s search query", "A paid advertising bid", "A page''s loading speed"]',1,3);
INSERT INTO skill_test_questions (test_id,question,options,correct_index,sort_order) VALUES (4,'Which heading tag should normally be used once per page as the main title?','["H1", "H2", "H4", "H6"]',0,4);
INSERT INTO skill_test_questions (test_id,question,options,correct_index,sort_order) VALUES (4,'Benefit-led copy focuses mainly on…','["A list of features only", "What the customer gains", "The company history", "Technical jargon"]',1,5);
-- Rehan already passed the Figma test (shows as a verified skill)
INSERT INTO skill_test_attempts (test_id,user_id,question_ids,status,score_percent,passed,started_at,finished_at) VALUES (1,4,'[1,2,3,4,5]','finished',100,1,(UTC_TIMESTAMP() - INTERVAL 10 DAY),(UTC_TIMESTAMP() - INTERVAL 10 DAY + INTERVAL 4 MINUTE));
-- Agency: Tariq owns 'Alavi Labs'; Junior is an active member (25% share); Amara has a pending invitation
INSERT INTO agencies (id,owner_id,name,tagline,description,status,created_at) VALUES (1,5,'Alavi Labs','Full-stack product engineering, delivered by a small senior team','We are a small team of engineers and a video specialist that ships web products end to end: architecture, build, launch and a launch video.','active',(UTC_TIMESTAMP() - INTERVAL 12 DAY));
INSERT INTO agency_members (agency_id,user_id,role,status,share_percent,invited_by,created_at,joined_at) VALUES (1,5,'owner','active',0,NULL,(UTC_TIMESTAMP() - INTERVAL 12 DAY),(UTC_TIMESTAMP() - INTERVAL 12 DAY)),(1,7,'member','active',25,5,(UTC_TIMESTAMP() - INTERVAL 11 DAY),(UTC_TIMESTAMP() - INTERVAL 10 DAY)),(1,8,'member','invited',15,5,(UTC_TIMESTAMP() - INTERVAL 1 DAY),NULL);
INSERT INTO notifications (user_id,type,body,link,is_read,created_at) VALUES (8,'agency_invite','Tariq Alavi invited you to join the agency "Alavi Labs".','pages/agency.php',0,(UTC_TIMESTAMP() - INTERVAL 1 DAY));
-- Referrals: Marcus referred Sasha (rewarded); Tariq referred Amara (pending until her first payment)
UPDATE users SET referred_by = 3 WHERE id = 6; UPDATE users SET referred_by = 5 WHERE id = 8;
INSERT INTO referrals (referrer_id,referred_id,status,reward,reason,created_at,rewarded_at) VALUES (3,6,'rewarded',10,'First payment released',(UTC_TIMESTAMP() - INTERVAL 50 DAY),(UTC_TIMESTAMP() - INTERVAL 30 DAY)),(5,8,'pending',NULL,NULL,(UTC_TIMESTAMP() - INTERVAL 6 DAY),NULL);
INSERT INTO transactions (user_id,contract_id,milestone_id,type,gross,fee,net,note,created_at) VALUES (3,NULL,NULL,'bonus',10,0,10,'Referral bonus: Sasha Meadows received their first payment',(UTC_TIMESTAMP() - INTERVAL 30 DAY));
-- Hourly contract: Marcus hired Junior at $25/hr (20 h/week cap). Last week is submitted, this week has open entries.
INSERT INTO jobs (id,client_id,category_id,subcategory,title,description,budget_type,budget_min,budget_max,duration_estimate,experience_level,location_type,urgency,nda,status,created_at) VALUES (12,3,5,'Video Editing','Weekly product video editing (hourly)','Ongoing weekly editing of short product demo and social videos. Hours are tracked on Docket and billed weekly.','hourly',20,30,'3 to 6 months','Intermediate','remote','standard',0,'in_progress',(UTC_TIMESTAMP() - INTERVAL 16 DAY));
INSERT INTO job_skills (job_id,skill_id) VALUES (12,17),(12,18);
INSERT INTO job_applications (id,job_id,freelancer_id,cover_letter,proposed_rate,estimated_duration,status,created_at) VALUES (9,12,7,'I edit product demos and social cuts every week and can start immediately; happy to track hours on Docket.',25,'Ongoing','accepted',(UTC_TIMESTAMP() - INTERVAL 15 DAY));
INSERT INTO contracts (id,job_id,application_id,client_id,freelancer_id,type,total_amount,hourly_rate,weekly_limit,start_date,status,terms,created_at) VALUES (3,12,9,3,7,'hourly',0,25,20,(CURDATE() - INTERVAL 14 DAY),'active','Standard Docket hourly contract. Hours are tracked on Docket and billed weekly after the client approves the timesheet.',(UTC_TIMESTAMP() - INTERVAL 14 DAY));
INSERT INTO time_entries (contract_id,user_id,work_date,minutes,description,source,created_at) VALUES
(3,7,DATE_SUB(DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY), INTERVAL 7 DAY),240,'Editing launch teaser','manual',(UTC_TIMESTAMP() - INTERVAL 7 DAY)),
(3,7,DATE_SUB(DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY), INTERVAL 6 DAY),210,'Colour grading demo clips','manual',(UTC_TIMESTAMP() - INTERVAL 6 DAY)),
(3,7,DATE_SUB(DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY), INTERVAL 5 DAY),300,'Social cut-downs (3 versions)','manual',(UTC_TIMESTAMP() - INTERVAL 5 DAY)),
(3,7,DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY),120,'Editing b-roll for feature video','manual',UTC_TIMESTAMP());
UPDATE time_entries SET ended_at = created_at WHERE source = 'manual' AND ended_at IS NULL;
INSERT INTO timesheets (contract_id,week_start,status,minutes,rate,amount,submitted_by,submitted_at,created_at) VALUES (3,DATE_SUB(DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY), INTERVAL 7 DAY),'submitted',750,25,312.50,7,(UTC_TIMESTAMP() - INTERVAL 1 DAY),(UTC_TIMESTAMP() - INTERVAL 7 DAY));
INSERT INTO notifications (user_id,type,body,link,is_read,created_at) VALUES (3,'timesheet_submitted','Junior Okafor submitted a timesheet: 12.5 h — $312.50.','pages/contract-details.php?id=3',0,(UTC_TIMESTAMP() - INTERVAL 1 DAY));
