
/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
DROP TABLE IF EXISTS `activity_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `activity_log` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `log_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `subject_id` bigint unsigned DEFAULT NULL,
  `event` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `causer_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `causer_id` bigint unsigned DEFAULT NULL,
  `attribute_changes` json DEFAULT NULL,
  `properties` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `subject` (`subject_type`,`subject_id`),
  KEY `causer` (`causer_type`,`causer_id`),
  KEY `activity_log_log_name_index` (`log_name`)
) ENGINE=InnoDB AUTO_INCREMENT=36 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `activity_log` WRITE;
/*!40000 ALTER TABLE `activity_log` DISABLE KEYS */;
INSERT INTO `activity_log` VALUES (1,'certificats','Certificat délivré','App\\Modules\\Certificats\\Models\\Certificate',1,NULL,NULL,NULL,'[]','{\"number\": \"PRA-CERT-2026-00001\", \"subject\": \"course:01JDEMO9032D32543729E7F9C0\"}','2026-12-12 14:34:27','2026-12-12 14:34:27'),(2,'auth','Connexion réussie',NULL,NULL,'login','App\\Models\\User',1,'[]','{\"ip\": \"127.0.0.1\"}','2026-12-14 14:21:17','2026-12-14 14:21:17'),(3,'default','Accueil actif modifié',NULL,NULL,NULL,'App\\Models\\User',1,'[]','{\"active_home\": \"elearning\"}','2026-12-14 14:22:07','2026-12-14 14:22:07'),(4,'default','Accueil actif modifié',NULL,NULL,NULL,'App\\Models\\User',1,'[]','{\"active_home\": \"digital\"}','2026-12-14 14:22:50','2026-12-14 14:22:50'),(5,'default','Accueil actif modifié',NULL,NULL,NULL,'App\\Models\\User',1,'[]','{\"active_home\": \"academie\"}','2026-12-14 14:23:17','2026-12-14 14:23:17'),(6,'default','Accueil actif modifié',NULL,NULL,NULL,'App\\Models\\User',1,'[]','{\"active_home\": \"chaleureux\"}','2026-12-14 14:23:36','2026-12-14 14:23:36'),(7,'liveclass','meetings.created','App\\Modules\\Programmes\\Models\\Cohort',3,NULL,'App\\Models\\User',1,'[]','[]','2026-12-14 14:25:57','2026-12-14 14:25:57'),(8,'certificats','Certificat délivré','App\\Modules\\Certificats\\Models\\Certificate',2,NULL,NULL,NULL,'[]','{\"number\": \"PRA-CERT-2026-00002\", \"subject\": \"course:01M9NATEMFWY0FDZ1AJEGWEZD9\"}','2026-12-14 15:06:48','2026-12-14 15:06:48'),(9,'auth','Connexion réussie',NULL,NULL,'login','App\\Models\\User',1,'[]','{\"ip\": \"127.0.0.1\"}','2026-12-14 15:21:09','2026-12-14 15:21:09'),(10,'liveclass','meetings.created','App\\Modules\\Programmes\\Models\\Cohort',3,NULL,'App\\Models\\User',1,'[]','[]','2026-12-14 15:24:35','2026-12-14 15:24:35'),(11,'liveclass','meetings.created','App\\Modules\\Programmes\\Models\\Cohort',2,NULL,'App\\Models\\User',1,'[]','[]','2026-12-14 15:25:39','2026-12-14 15:25:39'),(12,'modules','Module désactivé : metier',NULL,NULL,'module_disabled',NULL,NULL,'[]','{\"slug\": \"metier\"}','2026-12-14 15:49:35','2026-12-14 15:49:35'),(13,'auth','Connexion réussie',NULL,NULL,'login','App\\Models\\User',1,'[]','{\"ip\": \"127.0.0.1\"}','2026-12-14 15:57:47','2026-12-14 15:57:47'),(14,'liveclass','meetings.created','App\\Modules\\Programmes\\Models\\Cohort',3,NULL,'App\\Models\\User',1,'[]','[]','2026-12-14 16:25:59','2026-12-14 16:25:59'),(15,'auth','Connexion réussie',NULL,NULL,'login','App\\Models\\User',7,'[]','{\"ip\": \"127.0.0.1\"}','2026-12-14 16:47:15','2026-12-14 16:47:15'),(16,'default','Accueil actif modifié',NULL,NULL,NULL,'App\\Models\\User',1,'[]','{\"active_home\": \"elearning\"}','2026-12-14 16:53:56','2026-12-14 16:53:56'),(17,'default','Accueil actif modifié',NULL,NULL,NULL,'App\\Models\\User',1,'[]','{\"active_home\": \"institutionnel\"}','2026-12-14 16:54:01','2026-12-14 16:54:01'),(18,'default','Accueil actif modifié',NULL,NULL,NULL,'App\\Models\\User',1,'[]','{\"active_home\": \"academie\"}','2026-12-14 16:55:45','2026-12-14 16:55:45'),(19,'auth','Connexion réussie',NULL,NULL,'login','App\\Models\\User',1,'[]','{\"ip\": \"127.0.0.1\"}','2026-12-14 19:31:55','2026-12-14 19:31:55'),(20,'auth','Connexion réussie',NULL,NULL,'login','App\\Models\\User',4,'[]','{\"ip\": \"127.0.0.1\"}','2026-12-14 19:46:18','2026-12-14 19:46:18'),(21,'auth','Connexion réussie',NULL,NULL,'login','App\\Models\\User',4,'[]','{\"ip\": \"127.0.0.1\"}','2026-12-14 21:35:39','2026-12-14 21:35:39'),(22,'auth','Connexion réussie',NULL,NULL,'login','App\\Models\\User',1,'[]','{\"ip\": \"127.0.0.1\"}','2026-12-14 21:37:04','2026-12-14 21:37:04'),(23,'auth','Connexion réussie',NULL,NULL,'login','App\\Models\\User',1,'[]','{\"ip\": \"127.0.0.1\"}','2026-12-15 13:53:24','2026-12-15 13:53:24'),(24,'auth','Connexion réussie',NULL,NULL,'login','App\\Models\\User',1,'[]','{\"ip\": \"127.0.0.1\"}','2026-12-15 14:11:16','2026-12-15 14:11:16'),(25,'auth','Connexion réussie',NULL,NULL,'login','App\\Models\\User',1,'[]','{\"ip\": \"127.0.0.1\"}','2026-12-15 14:11:25','2026-12-15 14:11:25'),(26,'auth','Connexion réussie',NULL,NULL,'login','App\\Models\\User',2,'[]','{\"ip\": \"127.0.0.1\"}','2026-12-15 14:16:42','2026-12-15 14:16:42'),(27,'auth','Connexion réussie',NULL,NULL,'login','App\\Models\\User',4,'[]','{\"ip\": \"127.0.0.1\"}','2026-12-15 15:54:38','2026-12-15 15:54:38'),(28,'commerce','Paiement confirmé','App\\Modules\\Commerce\\Models\\Order',1,NULL,'App\\Models\\User',4,'[]','{\"amount\": 10000, \"source\": \"webhook\", \"invoice\": \"PRA-2026-00001\", \"payment\": \"PAY-PITGUASH6WIHPJL5\"}','2026-12-15 16:21:37','2026-12-15 16:21:37'),(29,'settings','Paramètres modifiés',NULL,NULL,'settings_updated','App\\Models\\User',1,'[]','{\"keys\": [\"logo_with_name\", \"vat_rate\", \"google_login_enabled\", \"google_login_client_id\", \"google_login_client_secret\", \"maintenance_enabled\"]}','2026-12-15 16:49:57','2026-12-15 16:49:57'),(30,'settings','Paramètres modifiés',NULL,NULL,'settings_updated','App\\Models\\User',1,'[]','{\"keys\": [\"google_login_client_secret\"]}','2026-12-15 16:56:57','2026-12-15 16:56:57'),(31,'auth','Connexion réussie',NULL,NULL,'login','App\\Models\\User',1,'[]','{\"ip\": \"127.0.0.1\"}','2026-12-15 17:38:24','2026-12-15 17:38:24'),(32,'auth','Connexion réussie',NULL,NULL,'login','App\\Models\\User',1,'[]','{\"ip\": \"127.0.0.1\"}','2026-12-15 17:38:30','2026-12-15 17:38:30'),(33,'settings','Paramètres modifiés',NULL,NULL,'settings_updated','App\\Models\\User',1,'[]','{\"keys\": [\"google_login_client_secret\"]}','2026-12-15 17:42:53','2026-12-15 17:42:53'),(34,'liveclass','meetings.created','App\\Modules\\Programmes\\Models\\Cohort',3,NULL,'App\\Models\\User',1,'[]','[]','2026-12-15 18:02:59','2026-12-15 18:02:59'),(35,'default','Accueil actif modifié',NULL,NULL,NULL,'App\\Models\\User',1,'[]','{\"active_home\": \"institutionnel\"}','2026-12-15 18:27:08','2026-12-15 18:27:08');
/*!40000 ALTER TABLE `activity_log` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `ai_usage_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ai_usage_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned DEFAULT NULL,
  `feature` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `provider` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `input_tokens` int unsigned NOT NULL DEFAULT '0',
  `output_tokens` int unsigned NOT NULL DEFAULT '0',
  `cost_fcfa` int unsigned NOT NULL DEFAULT '0' COMMENT 'Coût estimé en FCFA',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `error_code` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `ai_usage_logs_user_id_created_at_index` (`user_id`,`created_at`),
  KEY `ai_usage_logs_feature_index` (`feature`),
  KEY `ai_usage_logs_status_index` (`status`),
  KEY `ai_usage_logs_created_at_index` (`created_at`),
  CONSTRAINT `ai_usage_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `ai_usage_logs` WRITE;
/*!40000 ALTER TABLE `ai_usage_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `ai_usage_logs` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `announcements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `announcements` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `content` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `audience` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'all',
  `cohort_id` bigint unsigned DEFAULT NULL,
  `is_published` tinyint(1) NOT NULL DEFAULT '1',
  `publish_at` datetime DEFAULT NULL,
  `expires_at` datetime DEFAULT NULL,
  `pinned` tinyint(1) NOT NULL DEFAULT '0',
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `announcements_ulid_unique` (`ulid`),
  KEY `announcements_created_by_foreign` (`created_by`),
  KEY `announcements_audience_index` (`audience`),
  KEY `announcements_cohort_id_index` (`cohort_id`),
  CONSTRAINT `announcements_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `announcements` WRITE;
/*!40000 ALTER TABLE `announcements` DISABLE KEYS */;
/*!40000 ALTER TABLE `announcements` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `builder_form_submissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `builder_form_submissions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `builder_form_id` bigint unsigned NOT NULL,
  `data` json NOT NULL,
  `ip_hash` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `builder_form_submissions_builder_form_id_foreign` (`builder_form_id`),
  KEY `builder_form_submissions_created_at_index` (`created_at`),
  CONSTRAINT `builder_form_submissions_builder_form_id_foreign` FOREIGN KEY (`builder_form_id`) REFERENCES `builder_forms` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `builder_form_submissions` WRITE;
/*!40000 ALTER TABLE `builder_form_submissions` DISABLE KEYS */;
/*!40000 ALTER TABLE `builder_form_submissions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `builder_forms`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `builder_forms` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `fields` json NOT NULL,
  `notify_email` varchar(190) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `submit_label` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Envoyer',
  `success_message` varchar(300) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Merci, votre demande a bien été envoyée.',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `builder_forms_ulid_unique` (`ulid`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `builder_forms` WRITE;
/*!40000 ALTER TABLE `builder_forms` DISABLE KEYS */;
INSERT INTO `builder_forms` VALUES (1,'01M9NATEE8DXXEZQWJBRH6JH02','Demande d’information','[{\"key\": \"f1_nom\", \"help\": null, \"type\": \"text\", \"label\": \"Nom complet\", \"options\": [], \"required\": true}, {\"key\": \"f2_mail\", \"help\": null, \"type\": \"email\", \"label\": \"Adresse e-mail\", \"options\": [], \"required\": true}, {\"key\": \"f3_tel\", \"help\": \"Indicatif +226 par défaut.\", \"type\": \"phone\", \"label\": \"Téléphone (WhatsApp)\", \"options\": [], \"required\": false}, {\"key\": \"f4_prog\", \"help\": null, \"type\": \"select\", \"label\": \"Certificat qui vous intéresse\", \"options\": [\"PCMS\", \"Gestion des mutuelles\", \"Je ne sais pas encore\"], \"required\": true}, {\"key\": \"f5_msg\", \"help\": null, \"type\": \"textarea\", \"label\": \"Votre question\", \"options\": [], \"required\": false}, {\"key\": \"f6_ok\", \"help\": null, \"type\": \"consent\", \"label\": \"J’accepte que PRIME RISE ACADEMY me recontacte au sujet de ma demande.\", \"options\": [], \"required\": true}]',NULL,'Envoyer ma demande','Merci, votre demande est bien reçue. Nous vous répondons sous 24 h ouvrées.',1,'2026-12-12 14:34:27','2026-12-12 14:34:27');
/*!40000 ALTER TABLE `builder_forms` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `builder_media`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `builder_media` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `original_name` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mime` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `size` int unsigned NOT NULL,
  `alt` varchar(190) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `builder_media_ulid_unique` (`ulid`),
  UNIQUE KEY `builder_media_path_unique` (`path`),
  KEY `builder_media_user_id_foreign` (`user_id`),
  CONSTRAINT `builder_media_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `builder_media` WRITE;
/*!40000 ALTER TABLE `builder_media` DISABLE KEYS */;
/*!40000 ALTER TABLE `builder_media` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `builder_menus`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `builder_menus` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `location` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `items` json NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `builder_menus_location_unique` (`location`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `builder_menus` WRITE;
/*!40000 ALTER TABLE `builder_menus` DISABLE KEYS */;
INSERT INTO `builder_menus` VALUES (2,'main','[{\"url\": \"/\", \"label\": \"Accueil\", \"children\": [], \"external\": false}, {\"url\": \"/a-propos\", \"label\": \"À propos\", \"children\": [], \"external\": false}, {\"url\": \"/services\", \"label\": \"Services\", \"children\": [], \"external\": false}, {\"url\": \"/formations\", \"label\": \"Formations\", \"children\": [], \"external\": false}, {\"url\": \"/certificats\", \"label\": \"Certificats\", \"children\": [], \"external\": false}, {\"url\": \"/offres\", \"label\": \"Offres\", \"children\": [], \"external\": false}, {\"url\": \"/agenda\", \"label\": \"Agenda\", \"children\": [], \"external\": false}, {\"url\": \"/blog\", \"label\": \"Blog\", \"children\": [], \"external\": false}, {\"url\": \"/contact\", \"label\": \"Contact\", \"children\": [], \"external\": false}]','2026-12-14 14:26:55','2026-12-14 14:26:55');
/*!40000 ALTER TABLE `builder_menus` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `builder_page_versions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `builder_page_versions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `builder_page_id` bigint unsigned NOT NULL,
  `number` int unsigned NOT NULL,
  `title` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `note` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `blocks` json NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `builder_page_versions_builder_page_id_number_unique` (`builder_page_id`,`number`),
  KEY `builder_page_versions_user_id_foreign` (`user_id`),
  CONSTRAINT `builder_page_versions_builder_page_id_foreign` FOREIGN KEY (`builder_page_id`) REFERENCES `builder_pages` (`id`) ON DELETE CASCADE,
  CONSTRAINT `builder_page_versions_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `builder_page_versions` WRITE;
/*!40000 ALTER TABLE `builder_page_versions` DISABLE KEYS */;
/*!40000 ALTER TABLE `builder_page_versions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `builder_pages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `builder_pages` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `system_key` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `blocks` json NOT NULL,
  `draft_blocks` json DEFAULT NULL,
  `seo_title` varchar(160) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `seo_description` varchar(300) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `seo_image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `publish_at` timestamp NULL DEFAULT NULL,
  `published_at` timestamp NULL DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `updated_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `builder_pages_ulid_unique` (`ulid`),
  UNIQUE KEY `builder_pages_slug_unique` (`slug`),
  UNIQUE KEY `builder_pages_system_key_unique` (`system_key`),
  KEY `builder_pages_created_by_foreign` (`created_by`),
  KEY `builder_pages_updated_by_foreign` (`updated_by`),
  KEY `builder_pages_status_index` (`status`),
  CONSTRAINT `builder_pages_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `builder_pages_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `builder_pages` WRITE;
/*!40000 ALTER TABLE `builder_pages` DISABLE KEYS */;
INSERT INTO `builder_pages` VALUES (1,'01M9NATEFPSF8P76GBYX0ABRKB','Notre démarche en 5 étapes','notre-demarche',NULL,'published','[{\"id\": \"6bdhbvcquh\", \"type\": \"hero\", \"props\": {\"title\": \"Notre démarche en 5 étapes\", \"btn1_url\": \"/contact\", \"btn2_url\": \"/certificats\", \"subtitle\": \"Du premier échange à la remise de votre certificat : un parcours clair, accompagné à chaque étape.\", \"btn1_label\": \"Nous contacter\", \"btn2_label\": \"Voir les certificats\"}, \"style\": {\"bg\": \"gradient\", \"align\": \"center\", \"padding\": \"lg\"}, \"hidden\": false, \"children\": []}, {\"id\": \"f7oazfkva7\", \"type\": \"heading\", \"props\": {\"level\": \"2\", \"title\": \"Cinq étapes, un seul objectif : votre réussite\", \"subtitle\": \"Chaque étape est suivie par un formateur dédié.\"}, \"style\": {\"align\": \"center\", \"padding\": \"md\"}, \"hidden\": false, \"children\": []}, {\"id\": \"eth2lwazr1\", \"type\": \"cards\", \"props\": {\"items\": [{\"url\": \"\", \"icon\": \"target\", \"text\": \"Nous analysons votre situation et vos objectifs avec vous.\", \"title\": \"1. Diagnostic\"}, {\"url\": \"\", \"icon\": \"book-open\", \"text\": \"Nous vous orientons vers le certificat ou la formule adaptée.\", \"title\": \"2. Choix du parcours\"}, {\"url\": \"\", \"icon\": \"calendar\", \"text\": \"Réservez votre place et choisissez votre mode de paiement.\", \"title\": \"3. Inscription\"}, {\"url\": \"\", \"icon\": \"video\", \"text\": \"Séances en direct sur Zoom, toutes enregistrées, avec exercices pratiques.\", \"title\": \"4. Formation en direct\"}, {\"url\": \"\", \"icon\": \"award\", \"text\": \"Évaluation finale puis remise d’un certificat vérifiable par QR code.\", \"title\": \"5. Certification\"}], \"columns\": 3}, \"style\": {\"padding\": \"md\"}, \"hidden\": false, \"children\": []}, {\"id\": \"fu8iksfa7f\", \"type\": \"cta\", \"props\": {\"url\": \"/contact\", \"text\": \"Parlez-nous de votre projet : nous vous répondons sous 24 h ouvrées.\", \"label\": \"Demander des informations\", \"title\": \"Prêt à démarrer ?\"}, \"style\": {\"bg\": \"navy\", \"align\": \"center\", \"padding\": \"lg\"}, \"hidden\": false, \"children\": []}, {\"id\": \"kl8yos39a9\", \"type\": \"form\", \"props\": {\"form_id\": \"01M9NATEE8DXXEZQWJBRH6JH02\"}, \"style\": {\"padding\": \"md\"}, \"hidden\": false, \"children\": []}]',NULL,'Notre démarche en 5 étapes · PRIME RISE ACADEMY','Découvrez le parcours PRIME RISE : diagnostic, choix du certificat, inscription, formation en direct et certification.',NULL,NULL,'2026-12-12 14:34:27',NULL,NULL,'2026-12-12 14:34:27','2026-12-12 14:34:27'),(4,'01M9V1397VWFNM1HCPK8WF4C68','Accueil','site-home-academie','home.academie','draft','[]',NULL,NULL,NULL,NULL,NULL,NULL,1,1,'2026-12-14 19:39:57','2026-12-14 19:39:57');
/*!40000 ALTER TABLE `builder_pages` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `builder_redirects`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `builder_redirects` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `from_path` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `to_path` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status_code` smallint unsigned NOT NULL DEFAULT '301',
  `hits` int unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `builder_redirects_from_path_unique` (`from_path`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `builder_redirects` WRITE;
/*!40000 ALTER TABLE `builder_redirects` DISABLE KEYS */;
/*!40000 ALTER TABLE `builder_redirects` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `builder_templates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `builder_templates` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `blocks` json NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `builder_templates_ulid_unique` (`ulid`),
  KEY `builder_templates_user_id_foreign` (`user_id`),
  CONSTRAINT `builder_templates_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `builder_templates` WRITE;
/*!40000 ALTER TABLE `builder_templates` DISABLE KEYS */;
/*!40000 ALTER TABLE `builder_templates` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `cart_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cart_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `cart_id` bigint unsigned NOT NULL,
  `purchasable_type` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `purchasable_ulid` varchar(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `quantity` int unsigned NOT NULL DEFAULT '1',
  `source` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cart_items_cart_id_purchasable_type_purchasable_ulid_unique` (`cart_id`,`purchasable_type`,`purchasable_ulid`),
  CONSTRAINT `cart_items_cart_id_foreign` FOREIGN KEY (`cart_id`) REFERENCES `carts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `cart_items` WRITE;
/*!40000 ALTER TABLE `cart_items` DISABLE KEYS */;
INSERT INTO `cart_items` VALUES (1,1,'cohort','01M9NAT8SH3YQ1B1WFX3CW0DHY',1,'site','2026-12-14 16:47:15','2026-12-14 16:47:15');
/*!40000 ALTER TABLE `cart_items` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `carts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `carts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `coupon_code` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `carts_ulid_unique` (`ulid`),
  UNIQUE KEY `carts_user_id_unique` (`user_id`),
  CONSTRAINT `carts_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `carts` WRITE;
/*!40000 ALTER TABLE `carts` DISABLE KEYS */;
INSERT INTO `carts` VALUES (1,'01M9TQ71KDKWV2G4T9WZNT086G',7,NULL,'2026-12-14 16:47:15','2026-12-14 16:47:15'),(2,'01M9V1EXGZ0QXB1G39JTE6M8DB',4,NULL,'2026-12-14 19:46:18','2026-12-14 19:46:18');
/*!40000 ALTER TABLE `carts` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `certificate_sequences`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `certificate_sequences` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `series` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `year` smallint unsigned NOT NULL,
  `last_number` int unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `certificate_sequences_series_year_unique` (`series`,`year`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `certificate_sequences` WRITE;
/*!40000 ALTER TABLE `certificate_sequences` DISABLE KEYS */;
INSERT INTO `certificate_sequences` VALUES (1,'PRA-CERT',2026,2,'2026-12-12 14:34:23','2026-12-14 15:06:45');
/*!40000 ALTER TABLE `certificate_sequences` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `certificate_templates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `certificate_templates` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kind` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `orientation` varchar(12) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'landscape',
  `design` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'classique',
  `primary_color` char(7) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '#0A325D',
  `accent_color` char(7) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '#C19537',
  `heading` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `body` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `compliance_note` varchar(190) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `signatory_name` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `signatory_title` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `signature_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `is_default` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `certificate_templates_ulid_unique` (`ulid`),
  KEY `certificate_templates_kind_index` (`kind`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `certificate_templates` WRITE;
/*!40000 ALTER TABLE `certificate_templates` DISABLE KEYS */;
INSERT INTO `certificate_templates` VALUES (1,'01M9NATB7SN2R36XERPZ5BDJPD','Certificat de réussite','certificate','landscape','classique','#0A325D','#C19537','CERTIFICAT DE RÉUSSITE','pour avoir suivi avec succès la formation {{formation}}',NULL,'Aissata Aisha BELEM ép. SOULAMA','Fondatrice',NULL,1,1,'2026-12-12 14:34:23','2026-12-12 14:34:23'),(2,'01M9NATB88AAWZ7A676J5BP0K5','Attestation de suivi','attendance','landscape','moderne','#0A325D','#C19537','ATTESTATION DE SUIVI','pour avoir suivi la formation {{formation}}, d’une durée de {{heures}}',NULL,'Aissata Aisha BELEM ép. SOULAMA','Fondatrice',NULL,1,1,'2026-12-12 14:34:23','2026-12-14 15:06:44'),(3,'01M9THF0TTP7PSEEVPPEBQETJA','Certificat prestige','certificate','landscape','prestige','#0A325D','#C19537','CERTIFICAT DE RÉUSSITE','pour avoir suivi avec succès la formation {{formation}}',NULL,'Aissata Aisha BELEM ép. SOULAMA','Fondatrice',NULL,1,0,'2026-12-14 15:06:44','2026-12-14 15:06:45'),(4,'01M9THF0VSWNY2HCMD4G306DSN','Certificat institutionnel','certificate','landscape','institutionnel','#0A325D','#C19537','CERTIFICAT DE RÉUSSITE','pour avoir suivi avec succès la formation {{formation}}',NULL,'Aissata Aisha BELEM ép. SOULAMA','Fondatrice',NULL,1,0,'2026-12-14 15:06:44','2026-12-14 15:06:45'),(5,'01M9THF0WGVV5T2WJE1CWM5QQ1','Attestation de présence','attendance','landscape','epure','#0A325D','#C19537','ATTESTATION DE PRÉSENCE','pour sa participation à la session {{formation}}, tenue le {{date}}',NULL,'Aissata Aisha BELEM ép. SOULAMA','Fondatrice',NULL,1,0,'2026-12-14 15:06:45','2026-12-14 15:06:45');
/*!40000 ALTER TABLE `certificate_templates` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `certificates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `certificates` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `number` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `year` smallint unsigned NOT NULL,
  `sequence` int unsigned NOT NULL,
  `verification_code` char(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `certificate_template_id` bigint unsigned DEFAULT NULL,
  `subject_type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject_ulid` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `holder_name` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `instructor_name` varchar(190) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `hours` decimal(6,1) DEFAULT NULL,
  `score` decimal(5,1) DEFAULT NULL,
  `kind` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `compliance_note` varchar(190) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `issued_at` timestamp NOT NULL,
  `status` varchar(12) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'valid',
  `revoked_at` timestamp NULL DEFAULT NULL,
  `revocation_reason` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `revoked_by` bigint unsigned DEFAULT NULL,
  `issued_by` bigint unsigned DEFAULT NULL,
  `pdf_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `certificates_ulid_unique` (`ulid`),
  UNIQUE KEY `certificates_number_unique` (`number`),
  UNIQUE KEY `certificates_verification_code_unique` (`verification_code`),
  UNIQUE KEY `certificates_user_id_subject_type_subject_ulid_unique` (`user_id`,`subject_type`,`subject_ulid`),
  KEY `certificates_certificate_template_id_foreign` (`certificate_template_id`),
  KEY `certificates_revoked_by_foreign` (`revoked_by`),
  KEY `certificates_issued_by_foreign` (`issued_by`),
  KEY `certificates_subject_type_subject_ulid_index` (`subject_type`,`subject_ulid`),
  KEY `certificates_status_index` (`status`),
  CONSTRAINT `certificates_certificate_template_id_foreign` FOREIGN KEY (`certificate_template_id`) REFERENCES `certificate_templates` (`id`) ON DELETE SET NULL,
  CONSTRAINT `certificates_issued_by_foreign` FOREIGN KEY (`issued_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `certificates_revoked_by_foreign` FOREIGN KEY (`revoked_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `certificates_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `certificates` WRITE;
/*!40000 ALTER TABLE `certificates` DISABLE KEYS */;
INSERT INTO `certificates` VALUES (1,'01M9NATBAP6FMBV84098SQF6ZR','PRA-CERT-2026-00001',2026,1,'KV8JQWD6PR',4,1,'course','01JDEMO9032D32543729E7F9C0','Introduction à la protection sociale','Awa Ouédraogo','Aissata Aisha BELEM ép. SOULAMA',6.0,88.0,'certificate',NULL,'2026-12-12 14:34:23','valid',NULL,NULL,NULL,NULL,'certificats/2026/PRA-CERT-2026-00001.pdf','2026-12-12 14:34:23','2026-12-12 14:34:26'),(2,'01M9THF1421XCXJ78KRNFY9WZY','PRA-CERT-2026-00002',2026,2,'2KJYMEKKN4',4,1,'course','01M9NATEMFWY0FDZ1AJEGWEZD9','Introduction à la protection sociale','Awa Ouédraogo','Aissata Aisha BELEM ép. SOULAMA',6.0,88.0,'certificate',NULL,'2026-12-14 15:06:45','valid',NULL,NULL,NULL,NULL,'certificats/2026/PRA-CERT-2026-00002.pdf','2026-12-14 15:06:45','2026-12-14 15:06:47');
/*!40000 ALTER TABLE `certificates` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `charter_acknowledgements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `charter_acknowledgements` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `distribution_id` bigint unsigned NOT NULL,
  `name` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `acknowledged_at` timestamp NOT NULL,
  `ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `charter_acknowledgements_distribution_id_email_unique` (`distribution_id`,`email`),
  CONSTRAINT `charter_acknowledgements_distribution_id_foreign` FOREIGN KEY (`distribution_id`) REFERENCES `charter_distributions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `charter_acknowledgements` WRITE;
/*!40000 ALTER TABLE `charter_acknowledgements` DISABLE KEYS */;
INSERT INTO `charter_acknowledgements` VALUES (1,1,'Mariam Ouédraogo','mariam@pharmacie-faso.test','2026-12-09 14:34:29',NULL,'2026-12-12 14:34:29','2026-12-12 14:34:29');
/*!40000 ALTER TABLE `charter_acknowledgements` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `charter_distributions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `charter_distributions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `charter_id` bigint unsigned NOT NULL,
  `version` smallint unsigned NOT NULL,
  `organization_name` varchar(190) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `organization_id` bigint unsigned DEFAULT NULL,
  `mission_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `charter_distributions_ulid_unique` (`ulid`),
  KEY `charter_distributions_charter_id_foreign` (`charter_id`),
  KEY `charter_distributions_organization_id_index` (`organization_id`),
  KEY `charter_distributions_mission_id_index` (`mission_id`),
  CONSTRAINT `charter_distributions_charter_id_foreign` FOREIGN KEY (`charter_id`) REFERENCES `charters` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `charter_distributions` WRITE;
/*!40000 ALTER TABLE `charter_distributions` DISABLE KEYS */;
INSERT INTO `charter_distributions` VALUES (1,'01M9NATGGHAJRXG9H6ZTR3FXRN',1,1,'Pharmacie du Faso',NULL,NULL,'2026-12-12 14:34:29','2026-12-12 14:34:29');
/*!40000 ALTER TABLE `charter_distributions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `charter_versions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `charter_versions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `charter_id` bigint unsigned NOT NULL,
  `version` smallint unsigned NOT NULL,
  `blocks` json NOT NULL,
  `note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `charter_versions_charter_id_version_unique` (`charter_id`,`version`),
  CONSTRAINT `charter_versions_charter_id_foreign` FOREIGN KEY (`charter_id`) REFERENCES `charters` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `charter_versions` WRITE;
/*!40000 ALTER TABLE `charter_versions` DISABLE KEYS */;
INSERT INTO `charter_versions` VALUES (1,1,1,'[{\"body\": \"Nous saluons chaque personne dans les 30 secondes et lui proposons de l’aide.\", \"title\": \"Accueillir chaque patient\"}, {\"body\": \"Les échanges se font à voix basse ; aucune ordonnance n’est lisible par un autre client.\", \"title\": \"Respecter la confidentialité\"}, {\"body\": \"Nous expliquons chaque posologie et vérifions les interactions avant la délivrance.\", \"title\": \"Conseiller avec clarté\"}, {\"body\": \"Au-delà de 5 minutes, nous prévenons le patient du temps estimé.\", \"title\": \"Informer sur l’attente\"}]','Version initiale','2026-12-12 14:34:29','2026-12-12 14:34:29');
/*!40000 ALTER TABLE `charter_versions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `charters`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `charters` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sector` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `version` smallint unsigned NOT NULL DEFAULT '1',
  `blocks` json NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `charters_ulid_unique` (`ulid`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `charters` WRITE;
/*!40000 ALTER TABLE `charters` DISABLE KEYS */;
INSERT INTO `charters` VALUES (1,'01M9NATGFNAN2RPM6BM8TH0R6R','Charte d’accueil patient','Santé — officine',1,'[{\"body\": \"Nous saluons chaque personne dans les 30 secondes et lui proposons de l’aide.\", \"title\": \"Accueillir chaque patient\"}, {\"body\": \"Les échanges se font à voix basse ; aucune ordonnance n’est lisible par un autre client.\", \"title\": \"Respecter la confidentialité\"}, {\"body\": \"Nous expliquons chaque posologie et vérifions les interactions avant la délivrance.\", \"title\": \"Conseiller avec clarté\"}, {\"body\": \"Au-delà de 5 minutes, nous prévenons le patient du temps estimé.\", \"title\": \"Informer sur l’attente\"}]','2026-12-12 14:34:29','2026-12-12 14:34:29');
/*!40000 ALTER TABLE `charters` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `coaching_participants`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `coaching_participants` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `program_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `name` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(190) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `coaching_participants_program_id_foreign` (`program_id`),
  KEY `coaching_participants_user_id_foreign` (`user_id`),
  CONSTRAINT `coaching_participants_program_id_foreign` FOREIGN KEY (`program_id`) REFERENCES `coaching_programs` (`id`) ON DELETE CASCADE,
  CONSTRAINT `coaching_participants_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `coaching_participants` WRITE;
/*!40000 ALTER TABLE `coaching_participants` DISABLE KEYS */;
/*!40000 ALTER TABLE `coaching_participants` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `coaching_programs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `coaching_programs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kind` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'individual',
  `title` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `coach_user_id` bigint unsigned DEFAULT NULL,
  `coachee_user_id` bigint unsigned DEFAULT NULL,
  `coachee_name` varchar(160) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `organization_id` bigint unsigned DEFAULT NULL,
  `mission_id` bigint unsigned DEFAULT NULL,
  `objectives` text COLLATE utf8mb4_unicode_ci,
  `planned_sessions` smallint unsigned NOT NULL DEFAULT '6',
  `starts_on` date DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `summary` text COLLATE utf8mb4_unicode_ci,
  `milestones` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `coaching_programs_ulid_unique` (`ulid`),
  KEY `coaching_programs_coach_user_id_foreign` (`coach_user_id`),
  KEY `coaching_programs_coachee_user_id_foreign` (`coachee_user_id`),
  KEY `coaching_programs_organization_id_index` (`organization_id`),
  KEY `coaching_programs_mission_id_index` (`mission_id`),
  CONSTRAINT `coaching_programs_coach_user_id_foreign` FOREIGN KEY (`coach_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `coaching_programs_coachee_user_id_foreign` FOREIGN KEY (`coachee_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `coaching_programs` WRITE;
/*!40000 ALTER TABLE `coaching_programs` DISABLE KEYS */;
INSERT INTO `coaching_programs` VALUES (1,'01M9NATGCAKYCSJCVAN642Y4TY','individual','Coaching de la responsable d’officine',2,NULL,'Mariam Ouédraogo',NULL,NULL,'Déléguer davantage à l’équipe.\nAnimer une réunion hebdomadaire de 20 minutes.',6,'2026-11-12','active',NULL,NULL,'2026-12-12 14:34:29','2026-12-12 14:34:29');
/*!40000 ALTER TABLE `coaching_programs` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `coaching_sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `coaching_sessions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `program_id` bigint unsigned NOT NULL,
  `held_on` date NOT NULL,
  `duration_min` smallint unsigned NOT NULL DEFAULT '60',
  `shared_summary` text COLLATE utf8mb4_unicode_ci,
  `coach_notes` text COLLATE utf8mb4_unicode_ci,
  `coachee_notes` text COLLATE utf8mb4_unicode_ci,
  `action_plan` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `coaching_sessions_ulid_unique` (`ulid`),
  KEY `coaching_sessions_program_id_foreign` (`program_id`),
  CONSTRAINT `coaching_sessions_program_id_foreign` FOREIGN KEY (`program_id`) REFERENCES `coaching_programs` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `coaching_sessions` WRITE;
/*!40000 ALTER TABLE `coaching_sessions` DISABLE KEYS */;
INSERT INTO `coaching_sessions` VALUES (1,'01M9NATGE53DHRY3G4PSP2HC4M',1,'2026-11-21',60,'Clarification des objectifs et des priorités du trimestre.','Très investie ; difficulté à lâcher prise sur la caisse.',NULL,'[{\"due\": \"2026-11-28\", \"done\": true, \"label\": \"Lister les tâches déléguables\"}, {\"due\": \"2026-12-05\", \"done\": false, \"label\": \"Fixer le créneau de réunion d’équipe\"}]','2026-12-12 14:34:29','2026-12-12 14:34:29'),(2,'01M9NATGF7E1RBJC496VAN1GSJ',1,'2026-12-05',75,'Premier bilan : réunion de 15 minutes tenue deux fois.','Progrès nets sur la délégation ; travailler le feedback.',NULL,'[{\"due\": \"2026-12-19\", \"done\": false, \"label\": \"Donner un retour positif à chaque membre\"}]','2026-12-12 14:34:29','2026-12-12 14:34:29');
/*!40000 ALTER TABLE `coaching_sessions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `cohort_attendances`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cohort_attendances` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `cohort_session_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `minutes` smallint unsigned DEFAULT NULL,
  `present` tinyint(1) NOT NULL DEFAULT '0',
  `manual` tinyint(1) NOT NULL DEFAULT '0',
  `recorded_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cohort_attendances_cohort_session_id_user_id_unique` (`cohort_session_id`,`user_id`),
  KEY `cohort_attendances_user_id_foreign` (`user_id`),
  KEY `cohort_attendances_recorded_by_foreign` (`recorded_by`),
  CONSTRAINT `cohort_attendances_cohort_session_id_foreign` FOREIGN KEY (`cohort_session_id`) REFERENCES `cohort_sessions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `cohort_attendances_recorded_by_foreign` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `cohort_attendances_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `cohort_attendances` WRITE;
/*!40000 ALTER TABLE `cohort_attendances` DISABLE KEYS */;
/*!40000 ALTER TABLE `cohort_attendances` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `cohort_enrollments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cohort_enrollments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `cohort_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `source` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'site',
  `order_item_id` bigint unsigned DEFAULT NULL COMMENT 'Ligne de commande du module Commerce (sans clé étrangère)',
  `enrolled_at` datetime DEFAULT NULL,
  `cancelled_at` datetime DEFAULT NULL,
  `final_score` tinyint unsigned DEFAULT NULL,
  `final_passed` tinyint(1) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cohort_enrollments_cohort_id_user_id_unique` (`cohort_id`,`user_id`),
  UNIQUE KEY `cohort_enrollments_ulid_unique` (`ulid`),
  KEY `cohort_enrollments_user_id_foreign` (`user_id`),
  KEY `cohort_enrollments_status_index` (`status`),
  KEY `cohort_enrollments_source_index` (`source`),
  KEY `cohort_enrollments_order_item_id_index` (`order_item_id`),
  CONSTRAINT `cohort_enrollments_cohort_id_foreign` FOREIGN KEY (`cohort_id`) REFERENCES `cohorts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `cohort_enrollments_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `cohort_enrollments` WRITE;
/*!40000 ALTER TABLE `cohort_enrollments` DISABLE KEYS */;
INSERT INTO `cohort_enrollments` VALUES (1,'01M9NATA364X4G32JYAP73DQCN',2,4,'active','qr',NULL,'2026-12-12 14:34:22',NULL,NULL,NULL,'2026-12-12 14:34:22','2026-12-12 14:34:22');
/*!40000 ALTER TABLE `cohort_enrollments` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `cohort_excluded_dates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cohort_excluded_dates` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `cohort_id` bigint unsigned NOT NULL,
  `date` date NOT NULL,
  `reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cohort_excluded_dates_cohort_id_date_unique` (`cohort_id`,`date`),
  CONSTRAINT `cohort_excluded_dates_cohort_id_foreign` FOREIGN KEY (`cohort_id`) REFERENCES `cohorts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `cohort_excluded_dates` WRITE;
/*!40000 ALTER TABLE `cohort_excluded_dates` DISABLE KEYS */;
/*!40000 ALTER TABLE `cohort_excluded_dates` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `cohort_sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cohort_sessions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `cohort_id` bigint unsigned NOT NULL,
  `number` smallint unsigned NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `starts_at` datetime NOT NULL COMMENT 'UTC',
  `ends_at` datetime NOT NULL COMMENT 'UTC',
  `original_starts_at` datetime DEFAULT NULL COMMENT 'Date prévue avant report',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'scheduled',
  `meeting_url` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `recording_url` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cohort_sessions_ulid_unique` (`ulid`),
  KEY `cohort_sessions_cohort_id_foreign` (`cohort_id`),
  KEY `cohort_sessions_starts_at_index` (`starts_at`),
  KEY `cohort_sessions_status_index` (`status`),
  CONSTRAINT `cohort_sessions_cohort_id_foreign` FOREIGN KEY (`cohort_id`) REFERENCES `cohorts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=73 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `cohort_sessions` WRITE;
/*!40000 ALTER TABLE `cohort_sessions` DISABLE KEYS */;
INSERT INTO `cohort_sessions` VALUES (1,'01M9NAT8XCN3N624HFC2R6N1KC',1,1,NULL,'2027-01-11 19:00:00','2027-01-11 20:00:00',NULL,'scheduled',NULL,NULL,'2026-12-12 14:34:21','2026-12-12 14:34:21'),(2,'01M9NAT8Z0HJFNTFKB308EJZ9Y',1,2,NULL,'2027-01-13 19:00:00','2027-01-13 20:00:00',NULL,'scheduled',NULL,NULL,'2026-12-12 14:34:21','2026-12-12 14:34:21'),(3,'01M9NAT8ZD364VWP877QMM9Y1J',1,3,NULL,'2027-01-18 19:00:00','2027-01-18 20:00:00',NULL,'scheduled',NULL,NULL,'2026-12-12 14:34:21','2026-12-12 14:34:21'),(4,'01M9NAT8ZMZ3M1K0YW38K348BM',1,4,NULL,'2027-01-20 19:00:00','2027-01-20 20:00:00',NULL,'scheduled',NULL,NULL,'2026-12-12 14:34:21','2026-12-12 14:34:21'),(5,'01M9NAT8ZVW279SQKK4Z5HQ2BR',1,5,NULL,'2027-01-25 19:00:00','2027-01-25 20:00:00',NULL,'scheduled',NULL,NULL,'2026-12-12 14:34:21','2026-12-12 14:34:21'),(6,'01M9NAT902BW2CKRC41T6YPYFR',1,6,NULL,'2027-01-27 19:00:00','2027-01-27 20:00:00',NULL,'scheduled',NULL,NULL,'2026-12-12 14:34:21','2026-12-12 14:34:21'),(7,'01M9NAT90ANNY6432F5HE8ZW4K',1,7,NULL,'2027-02-01 19:00:00','2027-02-01 20:00:00',NULL,'scheduled',NULL,NULL,'2026-12-12 14:34:21','2026-12-12 14:34:21'),(8,'01M9NAT90G2R4X9MYH42H84F85',1,8,NULL,'2027-02-03 19:00:00','2027-02-03 20:00:00',NULL,'scheduled',NULL,NULL,'2026-12-12 14:34:21','2026-12-12 14:34:21'),(9,'01M9NAT90P5NHTD0ZS1Y98D9DK',1,9,NULL,'2027-02-08 19:00:00','2027-02-08 20:00:00',NULL,'scheduled',NULL,NULL,'2026-12-12 14:34:21','2026-12-12 14:34:21'),(10,'01M9NAT90XG4SE0W1S1HAWC0G4',1,10,NULL,'2027-02-10 19:00:00','2027-02-10 20:00:00',NULL,'scheduled',NULL,NULL,'2026-12-12 14:34:21','2026-12-12 14:34:21'),(11,'01M9NAT914N6KJPQ48QJ4PYX8T',1,11,NULL,'2027-02-15 19:00:00','2027-02-15 20:00:00',NULL,'scheduled',NULL,NULL,'2026-12-12 14:34:21','2026-12-12 14:34:21'),(12,'01M9NAT919QRVT0JZ13NF4H1G2',1,12,NULL,'2027-02-17 19:00:00','2027-02-17 20:00:00',NULL,'scheduled',NULL,NULL,'2026-12-12 14:34:21','2026-12-12 14:34:21'),(13,'01M9NAT91GEMP4Y0TQKBDQBNKY',1,13,NULL,'2027-02-22 19:00:00','2027-02-22 20:00:00',NULL,'scheduled',NULL,NULL,'2026-12-12 14:34:21','2026-12-12 14:34:21'),(14,'01M9NAT91QFAPFKN6EJ665EV5C',1,14,NULL,'2027-02-24 19:00:00','2027-02-24 20:00:00',NULL,'scheduled',NULL,NULL,'2026-12-12 14:34:21','2026-12-12 14:34:21'),(15,'01M9NAT91X9BZVH9QVB365B2EW',1,15,NULL,'2027-03-01 19:00:00','2027-03-01 20:00:00',NULL,'scheduled',NULL,NULL,'2026-12-12 14:34:21','2026-12-12 14:34:21'),(16,'01M9NAT924FEF8XXRWTRR0NMKN',1,16,NULL,'2027-03-03 19:00:00','2027-03-03 20:00:00',NULL,'scheduled',NULL,NULL,'2026-12-12 14:34:21','2026-12-12 14:34:21'),(17,'01M9NAT92BC5KNBQVJ7WHDRK9G',1,17,NULL,'2027-03-08 19:00:00','2027-03-08 20:00:00',NULL,'scheduled',NULL,NULL,'2026-12-12 14:34:21','2026-12-12 14:34:21'),(18,'01M9NAT92JT4QJ5A5SCDNNYMWB',1,18,NULL,'2027-03-10 19:00:00','2027-03-10 20:00:00',NULL,'scheduled',NULL,NULL,'2026-12-12 14:34:21','2026-12-12 14:34:21'),(19,'01M9NAT92S0HE7HXMTME2VAJV6',1,19,NULL,'2027-03-15 19:00:00','2027-03-15 20:00:00',NULL,'scheduled',NULL,NULL,'2026-12-12 14:34:21','2026-12-12 14:34:21'),(20,'01M9NAT930Z827S03BK7FRFMQN',1,20,NULL,'2027-03-17 19:00:00','2027-03-17 20:00:00',NULL,'scheduled',NULL,NULL,'2026-12-12 14:34:21','2026-12-12 14:34:21'),(21,'01M9NAT9379G9TP2D18E30Z5ZG',1,21,NULL,'2027-03-22 19:00:00','2027-03-22 20:00:00',NULL,'scheduled',NULL,NULL,'2026-12-12 14:34:21','2026-12-12 14:34:21'),(22,'01M9NAT93E1J092QZ60GPXQTJJ',1,22,NULL,'2027-03-24 19:00:00','2027-03-24 20:00:00',NULL,'scheduled',NULL,NULL,'2026-12-12 14:34:21','2026-12-12 14:34:21'),(23,'01M9NAT93NJ4YJQKKT1T421ZY5',1,23,NULL,'2027-03-29 19:00:00','2027-03-29 20:00:00',NULL,'scheduled',NULL,NULL,'2026-12-12 14:34:21','2026-12-12 14:34:21'),(24,'01M9NAT93WKC7CTYA079Z5QR9T',1,24,NULL,'2027-03-31 19:00:00','2027-03-31 20:00:00',NULL,'scheduled',NULL,NULL,'2026-12-12 14:34:21','2026-12-12 14:34:21'),(25,'01M9NAT98Y8ATTS311P2HAANRH',2,1,NULL,'2027-03-22 19:00:00','2027-03-22 20:00:00',NULL,'scheduled','https://simulateur.prime-rise.test/reunion/88151594996',NULL,'2026-12-12 14:34:21','2026-12-14 15:25:38'),(26,'01M9NAT9966AYFMSX5MXTR3TNX',2,2,NULL,'2027-03-24 19:00:00','2027-03-24 20:00:00',NULL,'scheduled','https://simulateur.prime-rise.test/reunion/84926831937',NULL,'2026-12-12 14:34:21','2026-12-14 15:25:38'),(27,'01M9NAT99FQPWZX1D49QG6XPPZ',2,3,NULL,'2027-03-29 19:00:00','2027-03-29 20:00:00',NULL,'scheduled','https://simulateur.prime-rise.test/reunion/82649339000',NULL,'2026-12-12 14:34:21','2026-12-14 15:25:38'),(28,'01M9NAT99RXKXEJFXABYBVAY82',2,4,NULL,'2027-03-31 19:00:00','2027-03-31 20:00:00',NULL,'scheduled','https://simulateur.prime-rise.test/reunion/89926326566',NULL,'2026-12-12 14:34:21','2026-12-14 15:25:38'),(29,'01M9NAT9A0FNHDFYG7VBAXNWAC',2,5,NULL,'2027-04-05 19:00:00','2027-04-05 20:00:00',NULL,'scheduled','https://simulateur.prime-rise.test/reunion/86282590038',NULL,'2026-12-12 14:34:21','2026-12-14 15:25:38'),(30,'01M9NAT9A8JQREJH4VG54HC3T7',2,6,NULL,'2027-04-07 19:00:00','2027-04-07 20:00:00',NULL,'scheduled','https://simulateur.prime-rise.test/reunion/87646515996',NULL,'2026-12-12 14:34:21','2026-12-14 15:25:38'),(31,'01M9NAT9AHB028M7F1KYGQ9S59',2,7,NULL,'2027-04-12 19:00:00','2027-04-12 20:00:00',NULL,'scheduled','https://simulateur.prime-rise.test/reunion/83125809794',NULL,'2026-12-12 14:34:21','2026-12-14 15:25:38'),(32,'01M9NAT9AT08JKZR2W7S100QGJ',2,8,NULL,'2027-04-14 19:00:00','2027-04-14 20:00:00',NULL,'scheduled','https://simulateur.prime-rise.test/reunion/84080200462',NULL,'2026-12-12 14:34:21','2026-12-14 15:25:38'),(33,'01M9NAT9B22GT2MZFH27R6TYN4',2,9,NULL,'2027-04-19 19:00:00','2027-04-19 20:00:00',NULL,'scheduled','https://simulateur.prime-rise.test/reunion/86442494407',NULL,'2026-12-12 14:34:21','2026-12-14 15:25:38'),(34,'01M9NAT9BASGFNK0ZSSNC6ESQW',2,10,NULL,'2027-04-21 19:00:00','2027-04-21 20:00:00',NULL,'scheduled','https://simulateur.prime-rise.test/reunion/86655577150',NULL,'2026-12-12 14:34:21','2026-12-14 15:25:38'),(35,'01M9NAT9BJNP4JZJK1H81V573T',2,11,NULL,'2027-04-26 19:00:00','2027-04-26 20:00:00',NULL,'scheduled','https://simulateur.prime-rise.test/reunion/83459986841',NULL,'2026-12-12 14:34:21','2026-12-14 15:25:38'),(36,'01M9NAT9BVYNA6S579C90GHHN7',2,12,NULL,'2027-04-28 19:00:00','2027-04-28 20:00:00',NULL,'scheduled','https://simulateur.prime-rise.test/reunion/83233548607',NULL,'2026-12-12 14:34:21','2026-12-14 15:25:38'),(37,'01M9NAT9C3T1PVXKS36NBB9GPQ',2,13,NULL,'2027-05-03 19:00:00','2027-05-03 20:00:00',NULL,'scheduled','https://simulateur.prime-rise.test/reunion/88401277143',NULL,'2026-12-12 14:34:21','2026-12-14 15:25:38'),(38,'01M9NAT9CC2R6AW274KY4WXCRR',2,14,NULL,'2027-05-05 19:00:00','2027-05-05 20:00:00',NULL,'scheduled','https://simulateur.prime-rise.test/reunion/84132386635',NULL,'2026-12-12 14:34:21','2026-12-14 15:25:39'),(39,'01M9NAT9CNN4G7YAZD38D6F8YR',2,15,NULL,'2027-05-10 19:00:00','2027-05-10 20:00:00',NULL,'scheduled','https://simulateur.prime-rise.test/reunion/86991587141',NULL,'2026-12-12 14:34:21','2026-12-14 15:25:39'),(40,'01M9NAT9CYSQJ3A92GRK8FV5TD',2,16,NULL,'2027-05-12 19:00:00','2027-05-12 20:00:00',NULL,'scheduled','https://simulateur.prime-rise.test/reunion/87196599728',NULL,'2026-12-12 14:34:21','2026-12-14 15:25:39'),(41,'01M9NAT9D7HAK1ZYPPY9AQAGFA',2,17,NULL,'2027-05-17 19:00:00','2027-05-17 20:00:00',NULL,'scheduled','https://simulateur.prime-rise.test/reunion/83901240789',NULL,'2026-12-12 14:34:21','2026-12-14 15:25:39'),(42,'01M9NAT9DEJ5WMTXKPCDJ4W8DC',2,18,NULL,'2027-05-19 19:00:00','2027-05-19 20:00:00',NULL,'scheduled','https://simulateur.prime-rise.test/reunion/81290897869',NULL,'2026-12-12 14:34:21','2026-12-14 15:25:39'),(43,'01M9NAT9DQ1D73DA80DFWDPYHK',2,19,NULL,'2027-05-24 19:00:00','2027-05-24 20:00:00',NULL,'scheduled','https://simulateur.prime-rise.test/reunion/88223310213',NULL,'2026-12-12 14:34:22','2026-12-14 15:25:39'),(44,'01M9NAT9E038BA3A6RZ760RNTN',2,20,NULL,'2027-05-26 19:00:00','2027-05-26 20:00:00',NULL,'scheduled','https://simulateur.prime-rise.test/reunion/89372473545',NULL,'2026-12-12 14:34:22','2026-12-14 15:25:39'),(45,'01M9NAT9E8KYP125FAK64FC2S1',2,21,NULL,'2027-05-31 19:00:00','2027-05-31 20:00:00',NULL,'scheduled','https://simulateur.prime-rise.test/reunion/86633540578',NULL,'2026-12-12 14:34:22','2026-12-14 15:25:39'),(46,'01M9NAT9EJF0P3Y56X71DE5CC7',2,22,NULL,'2027-06-02 19:00:00','2027-06-02 20:00:00',NULL,'scheduled','https://simulateur.prime-rise.test/reunion/89543428321',NULL,'2026-12-12 14:34:22','2026-12-14 15:25:39'),(47,'01M9NAT9ETJ5P5GQ0FFCG662T8',2,23,NULL,'2027-06-07 19:00:00','2027-06-07 20:00:00',NULL,'scheduled','https://simulateur.prime-rise.test/reunion/82993574105',NULL,'2026-12-12 14:34:22','2026-12-14 15:25:39'),(48,'01M9NAT9F2S3YS8DCZP6GT51ME',2,24,NULL,'2027-06-09 19:00:00','2027-06-09 20:00:00',NULL,'scheduled','https://simulateur.prime-rise.test/reunion/85627305310',NULL,'2026-12-12 14:34:22','2026-12-14 15:25:39'),(49,'01M9NAT9RVN0M3K9SRYJVQNK9V',3,1,NULL,'2027-03-23 19:00:00','2027-03-23 20:00:00',NULL,'scheduled','https://simulateur.prime-rise.test/reunion/88936577569',NULL,'2026-12-12 14:34:22','2026-12-14 14:25:57'),(50,'01M9NAT9SCXDDHP8QHG1GBQ7BT',3,2,NULL,'2027-03-25 19:00:00','2027-03-25 20:00:00',NULL,'scheduled','https://simulateur.prime-rise.test/reunion/82408563231',NULL,'2026-12-12 14:34:22','2026-12-14 14:25:57'),(51,'01M9NAT9SVVFEH7S0G5QENZY05',3,3,NULL,'2027-03-30 19:00:00','2027-03-30 20:00:00',NULL,'scheduled','https://simulateur.prime-rise.test/reunion/86902775841',NULL,'2026-12-12 14:34:22','2026-12-14 14:25:57'),(52,'01M9NAT9T9SQ9QHSX0J1P6HQ73',3,4,NULL,'2027-04-01 19:00:00','2027-04-01 20:00:00',NULL,'scheduled','https://simulateur.prime-rise.test/reunion/82267528367',NULL,'2026-12-12 14:34:22','2026-12-14 14:25:57'),(53,'01M9NAT9TXJV6G18Z4BSNNHCQ2',3,5,NULL,'2027-04-06 19:00:00','2027-04-06 20:00:00',NULL,'scheduled','https://simulateur.prime-rise.test/reunion/89894502198',NULL,'2026-12-12 14:34:22','2026-12-14 14:25:57'),(54,'01M9NAT9VE0HTQE7DP7WS99JF2',3,6,NULL,'2027-04-08 19:00:00','2027-04-08 20:00:00',NULL,'scheduled','https://simulateur.prime-rise.test/reunion/81351986371',NULL,'2026-12-12 14:34:22','2026-12-14 14:25:57'),(55,'01M9NAT9W2JR16GYDYC35NMD9Q',3,7,NULL,'2027-04-13 19:00:00','2027-04-13 20:00:00',NULL,'scheduled','https://simulateur.prime-rise.test/reunion/88360714583',NULL,'2026-12-12 14:34:22','2026-12-14 14:25:57'),(56,'01M9NAT9WEQ3AXFNSSM22JD6JQ',3,8,NULL,'2027-04-15 19:00:00','2027-04-15 20:00:00',NULL,'scheduled','https://simulateur.prime-rise.test/reunion/87924668944',NULL,'2026-12-12 14:34:22','2026-12-14 14:25:57'),(57,'01M9NAT9WQAE1RS5V73FJZX6S2',3,9,NULL,'2027-04-20 19:00:00','2027-04-20 20:00:00',NULL,'scheduled','https://simulateur.prime-rise.test/reunion/87342796760',NULL,'2026-12-12 14:34:22','2026-12-14 14:25:57'),(58,'01M9NAT9WX085STWF1F3AT5FRS',3,10,NULL,'2027-04-22 19:00:00','2027-04-22 20:00:00',NULL,'scheduled','https://simulateur.prime-rise.test/reunion/83208321580',NULL,'2026-12-12 14:34:22','2026-12-14 14:25:57'),(59,'01M9NAT9X4ED8HSSRRJJB0ZGNY',3,11,NULL,'2027-04-27 19:00:00','2027-04-27 20:00:00',NULL,'scheduled','https://simulateur.prime-rise.test/reunion/89433094636',NULL,'2026-12-12 14:34:22','2026-12-14 14:25:57'),(60,'01M9NAT9XA1BTK7Y57KFB70G91',3,12,NULL,'2027-04-29 19:00:00','2027-04-29 20:00:00',NULL,'scheduled','https://simulateur.prime-rise.test/reunion/83023042093',NULL,'2026-12-12 14:34:22','2026-12-14 14:25:57'),(61,'01M9NAT9XGTQTPXEXCCC82ZSA6',3,13,NULL,'2027-05-04 19:00:00','2027-05-04 20:00:00',NULL,'scheduled','https://simulateur.prime-rise.test/reunion/84620279395',NULL,'2026-12-12 14:34:22','2026-12-14 14:25:57'),(62,'01M9NAT9XPAM43XQKN4NB015X5',3,14,NULL,'2027-05-06 19:00:00','2027-05-06 20:00:00',NULL,'scheduled','https://simulateur.prime-rise.test/reunion/88185098209',NULL,'2026-12-12 14:34:22','2026-12-14 14:25:57'),(63,'01M9NAT9XX5EWQD6CGDV3YBGKQ',3,15,NULL,'2027-05-11 19:00:00','2027-05-11 20:00:00',NULL,'scheduled','https://simulateur.prime-rise.test/reunion/86143410024',NULL,'2026-12-12 14:34:22','2026-12-14 14:25:57'),(64,'01M9NAT9Y4FSTA52VJ2MXRQQM0',3,16,NULL,'2027-05-13 19:00:00','2027-05-13 20:00:00',NULL,'scheduled','https://simulateur.prime-rise.test/reunion/88055752393',NULL,'2026-12-12 14:34:22','2026-12-14 14:25:57'),(65,'01M9NAT9YAQWP703YVQ6B57VY0',3,17,NULL,'2027-05-18 19:00:00','2027-05-18 20:00:00',NULL,'scheduled','https://simulateur.prime-rise.test/reunion/88031546823',NULL,'2026-12-12 14:34:22','2026-12-14 14:25:57'),(66,'01M9NAT9YHXTJXW91C73F0Z3S8',3,18,NULL,'2027-05-20 19:00:00','2027-05-20 20:00:00',NULL,'scheduled','https://simulateur.prime-rise.test/reunion/89542403302',NULL,'2026-12-12 14:34:22','2026-12-14 14:25:57'),(67,'01M9NAT9YQP7N6FMZ22REVBZPG',3,19,NULL,'2027-05-25 19:00:00','2027-05-25 20:00:00',NULL,'scheduled','https://simulateur.prime-rise.test/reunion/83447259000',NULL,'2026-12-12 14:34:22','2026-12-14 14:25:57'),(68,'01M9NAT9YYAFN8NDNBF29H138Q',3,20,NULL,'2027-05-27 19:00:00','2027-05-27 20:00:00',NULL,'scheduled','https://simulateur.prime-rise.test/reunion/82705442092',NULL,'2026-12-12 14:34:22','2026-12-14 14:25:57'),(69,'01M9NAT9Z5QEVAYGK3S1VT0838',3,21,NULL,'2027-06-01 19:00:00','2027-06-01 20:00:00',NULL,'scheduled','https://simulateur.prime-rise.test/reunion/87037579514',NULL,'2026-12-12 14:34:22','2026-12-14 14:25:57'),(70,'01M9NAT9ZC6W1JJNYR1413091P',3,22,NULL,'2027-06-03 19:00:00','2027-06-03 20:00:00',NULL,'scheduled','https://simulateur.prime-rise.test/reunion/85386563460',NULL,'2026-12-12 14:34:22','2026-12-14 14:25:57'),(71,'01M9NAT9ZJC5VA8CA93BV51WT1',3,23,NULL,'2027-06-08 19:00:00','2027-06-08 20:00:00',NULL,'scheduled','https://simulateur.prime-rise.test/reunion/84945855455',NULL,'2026-12-12 14:34:22','2026-12-14 14:25:57'),(72,'01M9NAT9ZSB2VY5D2QGTJ90S0W',3,24,NULL,'2027-06-10 19:00:00','2027-06-10 20:00:00',NULL,'scheduled','https://simulateur.prime-rise.test/reunion/86140763412',NULL,'2026-12-12 14:34:22','2026-12-14 14:25:57');
/*!40000 ALTER TABLE `cohort_sessions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `cohort_slots`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cohort_slots` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `cohort_id` bigint unsigned NOT NULL,
  `weekday` tinyint unsigned NOT NULL COMMENT 'ISO : 1 = lundi … 7 = dimanche',
  `starts_at` time NOT NULL COMMENT 'GMT',
  `ends_at` time NOT NULL COMMENT 'GMT',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `cohort_slots_cohort_id_foreign` (`cohort_id`),
  CONSTRAINT `cohort_slots_cohort_id_foreign` FOREIGN KEY (`cohort_id`) REFERENCES `cohorts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `cohort_slots` WRITE;
/*!40000 ALTER TABLE `cohort_slots` DISABLE KEYS */;
INSERT INTO `cohort_slots` VALUES (1,1,1,'19:00:00','20:00:00','2026-12-12 14:34:21','2026-12-12 14:34:21'),(2,1,3,'19:00:00','20:00:00','2026-12-12 14:34:21','2026-12-12 14:34:21'),(3,2,1,'19:00:00','20:00:00','2026-12-12 14:34:21','2026-12-12 14:34:21'),(4,2,3,'19:00:00','20:00:00','2026-12-12 14:34:21','2026-12-12 14:34:21'),(5,3,2,'19:00:00','20:00:00','2026-12-12 14:34:22','2026-12-12 14:34:22'),(6,3,4,'19:00:00','20:00:00','2026-12-12 14:34:22','2026-12-12 14:34:22');
/*!40000 ALTER TABLE `cohort_slots` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `cohorts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cohorts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `programme_id` bigint unsigned NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `starts_on` date NOT NULL,
  `ends_on` date NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `capacity` int unsigned DEFAULT NULL,
  `price` int unsigned DEFAULT NULL COMMENT 'FCFA ; null = tarif du programme',
  `installment_plans` json DEFAULT NULL,
  `enrollment_deadline` date DEFAULT NULL,
  `meeting_url` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `allow_late_enrollment` tinyint(1) NOT NULL DEFAULT '0',
  `recording_access_months` smallint unsigned DEFAULT NULL COMMENT 'null = illimité',
  `min_attendance_percent` tinyint unsigned NOT NULL DEFAULT '80',
  `final_validation` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'none',
  `final_min_score` tinyint unsigned DEFAULT NULL,
  `short_code` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cohorts_ulid_unique` (`ulid`),
  UNIQUE KEY `cohorts_short_code_unique` (`short_code`),
  KEY `cohorts_programme_id_starts_on_index` (`programme_id`,`starts_on`),
  KEY `cohorts_status_index` (`status`),
  CONSTRAINT `cohorts_programme_id_foreign` FOREIGN KEY (`programme_id`) REFERENCES `programmes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `cohorts` WRITE;
/*!40000 ALTER TABLE `cohorts` DISABLE KEYS */;
INSERT INTO `cohorts` VALUES (1,'01M9NAT8SH3YQ1B1WFX3CW0DHY',1,'Cohorte janvier 2027','2027-01-11','2027-04-02','open',NULL,NULL,'[\"full\", \"half\", \"three\"]','2027-01-08','https://zoom.us/j/0000000000',0,12,80,'project',NULL,'mutuelle-janv-2027','2026-12-12 14:34:21','2026-12-12 14:34:21',NULL),(2,'01M9NAT97HVKZ890DSR7GJRJC6',2,'Cohorte mars 2027','2027-03-22','2027-06-09','open',NULL,NULL,'[\"full\", \"half\", \"three\"]','2027-03-19','https://zoom.us/j/0000000000',0,12,80,'assessment',60,'pcms-mars-2027','2026-12-12 14:34:21','2026-12-12 14:34:21',NULL),(3,'01M9NAT9MEA9SGNWA2XH7FC72E',3,'Cohorte mars 2027','2027-03-23','2027-06-10','open',NULL,NULL,'[\"full\", \"half\", \"three\"]','2027-03-19','https://zoom.us/j/0000000000',0,12,80,'assessment',60,'csu-mars-2027','2026-12-12 14:34:22','2026-12-12 14:34:22',NULL);
/*!40000 ALTER TABLE `cohorts` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `contact_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `contact_messages` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `subject` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'new',
  `consented_at` timestamp NULL DEFAULT NULL,
  `handled_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `contact_messages_ulid_unique` (`ulid`),
  KEY `contact_messages_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `contact_messages` WRITE;
/*!40000 ALTER TABLE `contact_messages` DISABLE KEYS */;
/*!40000 ALTER TABLE `contact_messages` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `coupon_redemptions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `coupon_redemptions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `coupon_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `order_id` bigint unsigned NOT NULL,
  `discount_amount` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `coupon_redemptions_user_id_foreign` (`user_id`),
  KEY `coupon_redemptions_order_id_foreign` (`order_id`),
  KEY `coupon_redemptions_coupon_id_user_id_index` (`coupon_id`,`user_id`),
  CONSTRAINT `coupon_redemptions_coupon_id_foreign` FOREIGN KEY (`coupon_id`) REFERENCES `coupons` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `coupon_redemptions_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `coupon_redemptions_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `coupon_redemptions` WRITE;
/*!40000 ALTER TABLE `coupon_redemptions` DISABLE KEYS */;
/*!40000 ALTER TABLE `coupon_redemptions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `coupons`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `coupons` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(190) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `scope` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'global',
  `scope_types` json DEFAULT NULL,
  `discount_type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` int unsigned NOT NULL,
  `max_uses_per_user` int unsigned DEFAULT NULL,
  `max_uses_total` int unsigned DEFAULT NULL,
  `min_order_amount` int unsigned DEFAULT NULL,
  `starts_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `archived_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `coupons_ulid_unique` (`ulid`),
  UNIQUE KEY `coupons_code_unique` (`code`),
  KEY `coupons_is_active_index` (`is_active`),
  KEY `coupons_archived_at_index` (`archived_at`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `coupons` WRITE;
/*!40000 ALTER TABLE `coupons` DISABLE KEYS */;
INSERT INTO `coupons` VALUES (1,'01M9NATB2XAA1BZZHBM2ACC6WC','BIENVENUE10','Bienvenue : 10 % sur votre première formation','global',NULL,'percent',10,1,200,30000,NULL,'2027-03-12 23:59:59',1,NULL,'2026-12-12 14:34:23','2026-12-12 14:34:23'),(2,'01M9NATB38HZAYY1XFHBDQK2BW','GROUPE3','Inscription de groupe : 15 000 FCFA de remise dès 3 places','global',NULL,'fixed',15000,3,NULL,100000,NULL,'2027-06-12 23:59:59',1,NULL,'2026-12-12 14:34:23','2026-12-12 14:34:23');
/*!40000 ALTER TABLE `coupons` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `course_assignments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `course_assignments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `course_id` bigint unsigned NOT NULL,
  `lesson_id` bigint unsigned NOT NULL,
  `instructions` longtext COLLATE utf8mb4_unicode_ci,
  `attachments` json DEFAULT NULL COMMENT 'Pièces jointes sur disque privé',
  `due_at` datetime DEFAULT NULL,
  `grading` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'score',
  `pass_score` tinyint unsigned NOT NULL DEFAULT '10' COMMENT 'Sur 20',
  `allow_text` tinyint(1) NOT NULL DEFAULT '1',
  `max_files` tinyint unsigned NOT NULL DEFAULT '3',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `course_assignments_ulid_unique` (`ulid`),
  UNIQUE KEY `course_assignments_lesson_id_unique` (`lesson_id`),
  KEY `course_assignments_course_id_foreign` (`course_id`),
  CONSTRAINT `course_assignments_course_id_foreign` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `course_assignments_lesson_id_foreign` FOREIGN KEY (`lesson_id`) REFERENCES `course_lessons` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `course_assignments` WRITE;
/*!40000 ALTER TABLE `course_assignments` DISABLE KEYS */;
INSERT INTO `course_assignments` VALUES (1,'01M9NATF1B7JTVJPYYS1EKVR3T',1,8,'<p>Réalisez la carte de la protection sociale de votre pays : régimes existants, populations couvertes et non couvertes, puis trois priorités d’amélioration. Une page maximum, au format PDF, DOCX ou photo.</p>',NULL,'2027-01-11 14:34:27','score',10,1,3,'2026-12-12 14:34:27','2026-12-12 14:34:27');
/*!40000 ALTER TABLE `course_assignments` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `course_bundle_course`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `course_bundle_course` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `bundle_id` bigint unsigned NOT NULL,
  `course_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `course_bundle_course_bundle_id_course_id_unique` (`bundle_id`,`course_id`),
  KEY `course_bundle_course_course_id_foreign` (`course_id`),
  CONSTRAINT `course_bundle_course_bundle_id_foreign` FOREIGN KEY (`bundle_id`) REFERENCES `course_bundles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `course_bundle_course_course_id_foreign` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `course_bundle_course` WRITE;
/*!40000 ALTER TABLE `course_bundle_course` DISABLE KEYS */;
/*!40000 ALTER TABLE `course_bundle_course` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `course_bundles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `course_bundles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(170) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `price` int unsigned NOT NULL DEFAULT '0',
  `currency` char(3) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'XOF',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `course_bundles_ulid_unique` (`ulid`),
  UNIQUE KEY `course_bundles_slug_unique` (`slug`),
  KEY `course_bundles_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `course_bundles` WRITE;
/*!40000 ALTER TABLE `course_bundles` DISABLE KEYS */;
/*!40000 ALTER TABLE `course_bundles` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `course_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `course_categories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `parent_id` bigint unsigned DEFAULT NULL,
  `name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(140) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `color` varchar(9) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `position` int unsigned NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `course_categories_ulid_unique` (`ulid`),
  UNIQUE KEY `course_categories_slug_unique` (`slug`),
  KEY `course_categories_parent_id_foreign` (`parent_id`),
  KEY `course_categories_is_active_index` (`is_active`),
  CONSTRAINT `course_categories_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `course_categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `course_categories` WRITE;
/*!40000 ALTER TABLE `course_categories` DISABLE KEYS */;
INSERT INTO `course_categories` VALUES (1,'01M9NATEJNB7PHTZGSMZBJYEWN',NULL,'Mutualité sociale','mutualite-sociale',NULL,NULL,1,1,'2026-12-12 14:34:27','2026-12-12 14:34:27'),(2,'01M9NATEJXPT0V16W02V953WDQ',NULL,'Protection sociale et CSU','protection-sociale-et-csu',NULL,NULL,2,1,'2026-12-12 14:34:27','2026-12-12 14:34:27'),(3,'01M9NATEK6BKQWD3XE6MBBQ29V',NULL,'Gestion et comptabilité','gestion-et-comptabilite',NULL,NULL,3,1,'2026-12-12 14:34:27','2026-12-12 14:34:27'),(4,'01M9NATEKEC5N7DFMMT0ABHCTK',NULL,'Service client et accueil','service-client-et-accueil',NULL,NULL,4,1,'2026-12-12 14:34:27','2026-12-12 14:34:27');
/*!40000 ALTER TABLE `course_categories` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `course_chapters`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `course_chapters` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `course_id` bigint unsigned NOT NULL,
  `title` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `summary` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `position` int unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `course_chapters_ulid_unique` (`ulid`),
  KEY `course_chapters_course_id_position_index` (`course_id`,`position`),
  CONSTRAINT `course_chapters_course_id_foreign` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `course_chapters` WRITE;
/*!40000 ALTER TABLE `course_chapters` DISABLE KEYS */;
INSERT INTO `course_chapters` VALUES (1,'01M9NATENYF2ZJMKJJXVAPT90W',1,'Les fondamentaux de la protection sociale',NULL,1,'2026-12-12 14:34:27','2026-12-12 14:34:27'),(2,'01M9NATER1G7C8C32D3F0ZGM9E',1,'La mutuelle sociale et la CSU',NULL,2,'2026-12-12 14:34:27','2026-12-12 14:34:27'),(3,'01M9NATES4QZ5DK2H75SQ1BX4S',1,'Cartographier le système de son pays',NULL,3,'2026-12-12 14:34:27','2026-12-12 14:34:27'),(4,'01M9NATF2K28TW37H6PZVWRYPT',2,'Les fondamentaux de l’accueil',NULL,1,'2026-12-12 14:34:27','2026-12-12 14:34:27'),(5,'01M9NATF33WAKQZ9FZNYJ69GXZ',2,'Communication et écoute active',NULL,2,'2026-12-12 14:34:27','2026-12-12 14:34:27'),(6,'01M9NATF4DEGTVTR0TV6ZWTPB4',3,'Structure du Plan Comptable des Mutuelles Sociales',NULL,1,'2026-12-12 14:34:27','2026-12-12 14:34:27'),(7,'01M9TJA6Y8YCNZXSMD92KVQ2C6',4,'Les bases de la mutualité',NULL,1,'2026-12-14 15:21:35','2026-12-14 15:21:35'),(9,'01M9TXP26P0GG8DH1PDF1PT6YA',6,'module 1',NULL,1,'2026-12-14 18:40:18','2026-12-14 18:40:18');
/*!40000 ALTER TABLE `course_chapters` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `course_enrollments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `course_enrollments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `course_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `source` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'free',
  `order_item_id` bigint unsigned DEFAULT NULL COMMENT 'Ligne de commande du module Commerce (sans clé étrangère)',
  `bundle_ulid` char(26) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `enrolled_at` datetime NOT NULL,
  `expires_at` datetime DEFAULT NULL,
  `cancelled_at` datetime DEFAULT NULL,
  `last_lesson_id` bigint unsigned DEFAULT NULL,
  `progress_percent` tinyint unsigned NOT NULL DEFAULT '0',
  `completed_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `course_enrollments_course_id_user_id_unique` (`course_id`,`user_id`),
  UNIQUE KEY `course_enrollments_ulid_unique` (`ulid`),
  KEY `course_enrollments_user_id_foreign` (`user_id`),
  KEY `course_enrollments_status_index` (`status`),
  KEY `course_enrollments_source_index` (`source`),
  KEY `course_enrollments_order_item_id_index` (`order_item_id`),
  KEY `course_enrollments_bundle_ulid_index` (`bundle_ulid`),
  CONSTRAINT `course_enrollments_course_id_foreign` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `course_enrollments_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `course_enrollments` WRITE;
/*!40000 ALTER TABLE `course_enrollments` DISABLE KEYS */;
INSERT INTO `course_enrollments` VALUES (1,'01M9NATF5MR47YBMABHE68TJMS',1,4,'active','free',NULL,NULL,'2026-12-12 14:34:27',NULL,NULL,6,37,NULL,'2026-12-12 14:34:27','2026-12-15 16:26:57'),(2,'01M9TXTE5DBTEAJJ6T8DR4V243',6,1,'active','free',NULL,NULL,'2026-12-14 18:42:41',NULL,NULL,NULL,0,NULL,'2026-12-14 18:42:41','2026-12-14 18:42:41'),(3,'01M9X84V5T1F3XM5648T99CD5W',6,4,'active','purchase',1,NULL,'2026-12-15 16:21:37',NULL,NULL,NULL,0,NULL,'2026-12-15 16:21:37','2026-12-15 16:21:37');
/*!40000 ALTER TABLE `course_enrollments` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `course_instructor`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `course_instructor` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `course_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `is_primary` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `course_instructor_course_id_user_id_unique` (`course_id`,`user_id`),
  KEY `course_instructor_user_id_foreign` (`user_id`),
  CONSTRAINT `course_instructor_course_id_foreign` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `course_instructor_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `course_instructor` WRITE;
/*!40000 ALTER TABLE `course_instructor` DISABLE KEYS */;
INSERT INTO `course_instructor` VALUES (1,1,2,1),(2,2,2,1),(3,3,2,1);
/*!40000 ALTER TABLE `course_instructor` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `course_lesson_notes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `course_lesson_notes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `lesson_id` bigint unsigned NOT NULL,
  `body` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `course_lesson_notes_user_id_lesson_id_unique` (`user_id`,`lesson_id`),
  KEY `course_lesson_notes_lesson_id_foreign` (`lesson_id`),
  CONSTRAINT `course_lesson_notes_lesson_id_foreign` FOREIGN KEY (`lesson_id`) REFERENCES `course_lessons` (`id`) ON DELETE CASCADE,
  CONSTRAINT `course_lesson_notes_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `course_lesson_notes` WRITE;
/*!40000 ALTER TABLE `course_lesson_notes` DISABLE KEYS */;
/*!40000 ALTER TABLE `course_lesson_notes` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `course_lesson_progress`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `course_lesson_progress` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `enrollment_id` bigint unsigned NOT NULL,
  `lesson_id` bigint unsigned NOT NULL,
  `completed_at` datetime NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `course_lesson_progress_enrollment_id_lesson_id_unique` (`enrollment_id`,`lesson_id`),
  KEY `course_lesson_progress_lesson_id_foreign` (`lesson_id`),
  CONSTRAINT `course_lesson_progress_enrollment_id_foreign` FOREIGN KEY (`enrollment_id`) REFERENCES `course_enrollments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `course_lesson_progress_lesson_id_foreign` FOREIGN KEY (`lesson_id`) REFERENCES `course_lessons` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `course_lesson_progress` WRITE;
/*!40000 ALTER TABLE `course_lesson_progress` DISABLE KEYS */;
INSERT INTO `course_lesson_progress` VALUES (1,1,1,'2026-12-12 14:34:27','2026-12-12 14:34:27','2026-12-12 14:34:27'),(2,1,2,'2026-12-12 14:34:27','2026-12-12 14:34:27','2026-12-12 14:34:27'),(3,1,3,'2026-12-12 14:34:27','2026-12-12 14:34:27','2026-12-12 14:34:27');
/*!40000 ALTER TABLE `course_lesson_progress` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `course_lessons`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `course_lessons` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `course_id` bigint unsigned NOT NULL,
  `chapter_id` bigint unsigned NOT NULL,
  `title` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `summary` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `content` longtext COLLATE utf8mb4_unicode_ci COMMENT 'Leçon de lecture : HTML filtré par Purify',
  `video_source` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `video_url` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `file_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Disque privé « local »',
  `file_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `file_mime` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `file_size` bigint unsigned DEFAULT NULL,
  `external_url` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `live_starts_at` datetime DEFAULT NULL,
  `live_recording_url` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `duration_minutes` int unsigned DEFAULT NULL,
  `is_preview` tinyint(1) NOT NULL DEFAULT '0',
  `is_required` tinyint(1) NOT NULL DEFAULT '1',
  `drip_days` smallint unsigned DEFAULT NULL COMMENT 'Disponible X jours après l’inscription',
  `position` int unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `available_on` datetime DEFAULT NULL COMMENT 'Date d’ouverture fixe (GMT)',
  `attachments` json DEFAULT NULL COMMENT 'Fichiers joints sur disque privé',
  PRIMARY KEY (`id`),
  UNIQUE KEY `course_lessons_ulid_unique` (`ulid`),
  KEY `course_lessons_course_id_foreign` (`course_id`),
  KEY `course_lessons_chapter_id_position_index` (`chapter_id`,`position`),
  KEY `course_lessons_type_index` (`type`),
  CONSTRAINT `course_lessons_chapter_id_foreign` FOREIGN KEY (`chapter_id`) REFERENCES `course_chapters` (`id`) ON DELETE CASCADE,
  CONSTRAINT `course_lessons_course_id_foreign` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `course_lessons` WRITE;
/*!40000 ALTER TABLE `course_lessons` DISABLE KEYS */;
INSERT INTO `course_lessons` VALUES (1,'01M9NATEPZQN9HE5D04R9E0SJ2',1,1,'Qu’est-ce que la protection sociale ?','video','Vidéo de démonstration à remplacer : les risques sociaux et les réponses collectives.',NULL,'youtube','https://www.youtube.com/watch?v=aqz-KE-bpKQ',NULL,NULL,NULL,NULL,NULL,NULL,NULL,12,1,1,NULL,1,'2026-12-12 14:34:27','2026-12-12 14:34:27',NULL,NULL),(2,'01M9NATEQDS3RQ87VC98MT4A4M',1,1,'Lecture : assurance, assistance et services sociaux','text',NULL,'<h2>Trois mécanismes complémentaires</h2><ul><li><strong>L’assurance sociale</strong> repose sur des cotisations : on est couvert parce qu’on a cotisé (caisses de sécurité sociale, mutuelles).</li><li><strong>L’assistance sociale</strong> est financée par l’impôt ou l’aide extérieure et vise les personnes sans ressources (gratuité ciblée, filets sociaux).</li><li><strong>Les services sociaux</strong> accompagnent les personnes (orientation, action sociale).</li></ul><p>La couverture sanitaire universelle combine ces mécanismes pour que chacun accède aux soins sans difficulté financière.</p>',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,10,0,1,NULL,2,'2026-12-12 14:34:27','2026-12-12 14:34:27',NULL,NULL),(3,'01M9NATEQQ72MDTFSGW9XZVF3F',1,1,'Ressource : le règlement n°07/2009/CM/UEMOA','link','Texte de référence de la mutualité sociale dans l’espace UEMOA (site officiel de l’UEMOA).',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'https://www.uemoa.int',NULL,NULL,5,0,0,NULL,3,'2026-12-12 14:34:27','2026-12-12 14:34:27',NULL,NULL),(4,'01M9NATER9Q3XMVXXNHBRJJ931',1,2,'Le rôle des mutuelles sociales dans la CSU','video','Vidéo de démonstration à remplacer : groupe cible, cotisation, services couverts.',NULL,'youtube','https://www.youtube.com/watch?v=aqz-KE-bpKQ',NULL,NULL,NULL,NULL,NULL,NULL,NULL,15,0,1,NULL,1,'2026-12-12 14:34:27','2026-12-12 14:34:27',NULL,NULL),(5,'01M9NATERKHZ2S700PMM09D35E',1,2,'Lecture : qui est couvert et pourquoi ?','text',NULL,'<p>Travailleurs du secteur formel, agents publics, travailleurs de l’économie informelle, ménages ruraux, personnes indigentes : chaque population relève d’un mécanisme différent.</p><p>La mutuelle sociale touche particulièrement l’économie informelle et le monde rural, là où les caisses de sécurité sociale n’interviennent pas.</p>',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,12,0,1,0,2,'2026-12-12 14:34:27','2026-12-12 14:34:27',NULL,NULL),(6,'01M9NATERW5D9CDTGGTV9RT6ZM',1,2,'Quiz : les bases de la protection sociale','quiz',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,10,0,1,NULL,3,'2026-12-12 14:34:27','2026-12-12 14:34:27',NULL,NULL),(7,'01M9NATESDM9665YZW9CQD69KE',1,3,'Lecture : méthode de cartographie en 4 étapes','text',NULL,'<ol><li>Recenser les régimes existants (sécurité sociale, AMU, mutuelles, gratuités).</li><li>Identifier les populations couvertes et non couvertes.</li><li>Repérer les financements et les acteurs de gestion.</li><li>Dégager trois priorités d’amélioration réalistes.</li></ol>',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,15,0,1,NULL,1,'2026-12-12 14:34:27','2026-12-12 14:34:27',NULL,NULL),(8,'01M9NATESNX744M5P4DGA6926K',1,3,'Devoir : la carte de la protection sociale de mon pays','assignment',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,45,0,1,NULL,2,'2026-12-12 14:34:27','2026-12-12 14:34:27',NULL,NULL),(9,'01M9NATF2RGPN18YTZE26HG8ZP',2,4,'Les 5 premières secondes au comptoir','video','Vidéo de démonstration à remplacer.',NULL,'youtube','https://www.youtube.com/watch?v=aqz-KE-bpKQ',NULL,NULL,NULL,NULL,NULL,NULL,NULL,10,1,1,NULL,1,'2026-12-12 14:34:27','2026-12-12 14:34:27',NULL,NULL),(10,'01M9NATF2Y4E0ENWBGPH0AG146',2,4,'Lecture : la charte d’accueil de l’officine','text',NULL,'<p>Une charte d’accueil fixe des engagements simples et observables : saluer, sourire, reformuler, orienter, remercier.</p>',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,8,0,1,NULL,2,'2026-12-12 14:34:27','2026-12-12 14:34:27',NULL,NULL),(11,'01M9NATF37MNXDJNR8W8BA2KW2',2,5,'L’écoute active en 3 étapes','video','Vidéo de démonstration à remplacer.',NULL,'youtube','https://www.youtube.com/watch?v=aqz-KE-bpKQ',NULL,NULL,NULL,NULL,NULL,NULL,NULL,15,0,1,7,1,'2026-12-12 14:34:27','2026-12-12 14:34:27',NULL,NULL),(12,'01M9NATF4K87B9JFY1Q6Z07C6N',3,6,'Lecture : les classes de comptes du PCMS','text',NULL,'<p>Le PCMS organise les comptes par classes, des capitaux propres aux produits, avec des comptes propres aux cotisations et aux prestations.</p>',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,20,0,1,NULL,1,'2026-12-12 14:34:27','2026-12-12 14:34:27',NULL,NULL),(13,'01M9TJAYND5NZTQGPNWDTBE1MD',4,7,'Qu’est-ce qu’une mutuelle ?','text',NULL,'Une mutuelle regroupe des membres qui cotisent pour se protéger ensemble.',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,1,NULL,1,'2026-12-14 15:22:00','2026-12-14 15:22:00',NULL,NULL),(16,'01M9TXR53JG0WR5W2YEEM9W5Y0',6,9,'titre 1','video',NULL,NULL,'youtube','https://www.youtube.com/watch?v=zb7QZzR_pp0&list=PPSV',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,1,NULL,1,'2026-12-14 18:41:27','2026-12-14 18:41:27',NULL,NULL),(17,'01M9V3FE26VVW39VTGSAJ6V2Q1',6,9,'quizz 1','quiz',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,1,NULL,2,'2026-12-14 20:21:32','2026-12-14 20:21:32',NULL,NULL);
/*!40000 ALTER TABLE `course_lessons` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `course_questions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `course_questions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `course_id` bigint unsigned NOT NULL,
  `type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `prompt` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `points` tinyint unsigned NOT NULL DEFAULT '1',
  `options` json DEFAULT NULL COMMENT '[{key, text}]',
  `correct` json NOT NULL COMMENT 'Clés correctes ou réponses acceptées : jamais envoyé au navigateur avant correction',
  `explanation` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `course_questions_ulid_unique` (`ulid`),
  KEY `course_questions_course_id_foreign` (`course_id`),
  CONSTRAINT `course_questions_course_id_foreign` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `course_questions` WRITE;
/*!40000 ALTER TABLE `course_questions` DISABLE KEYS */;
INSERT INTO `course_questions` VALUES (1,'01M9NATEXJ7JS0N6YNXKW67Z8R',1,'single','Une caisse de sécurité sociale finance surtout ses prestations par :',2,'[{\"key\": \"a\", \"text\": \"Les cotisations de ses assurés\"}, {\"key\": \"b\", \"text\": \"L’impôt\"}, {\"key\": \"c\", \"text\": \"Les dons\"}]','[\"a\"]','L’assurance sociale repose sur la cotisation.','2026-12-12 14:34:27','2026-12-12 14:34:27'),(2,'01M9NATEYMAJG8WXWJBJMRWYGE',1,'multiple','Quels mécanismes font partie de la protection sociale ? (plusieurs réponses)',2,'[{\"key\": \"a\", \"text\": \"L’assurance sociale\"}, {\"key\": \"b\", \"text\": \"L’assistance sociale\"}, {\"key\": \"c\", \"text\": \"Les services sociaux\"}, {\"key\": \"d\", \"text\": \"Le crédit à la consommation\"}]','[\"a\", \"b\", \"c\"]','Le crédit n’est pas un mécanisme de protection sociale.','2026-12-12 14:34:27','2026-12-12 14:34:27'),(3,'01M9NATEZ88MP6K325PXYXZ1XZ',1,'true_false','Vrai ou faux : la CSU vise l’accès aux soins sans difficulté financière.',2,'[{\"key\": \"vrai\", \"text\": \"Vrai\"}, {\"key\": \"faux\", \"text\": \"Faux\"}]','[\"vrai\"]',NULL,'2026-12-12 14:34:27','2026-12-12 14:34:27'),(4,'01M9NATEZTA2S542RME9EE28T8',1,'single','Quel texte encadre la mutualité sociale dans l’espace UEMOA ?',2,'[{\"key\": \"a\", \"text\": \"Le règlement n°07/2009/CM/UEMOA\"}, {\"key\": \"b\", \"text\": \"Le code du travail\"}, {\"key\": \"c\", \"text\": \"L’Acte uniforme OHADA sur les sociétés\"}]','[\"a\"]',NULL,'2026-12-12 14:34:27','2026-12-12 14:34:27'),(5,'01M9NATF0G9SQZ4EZSSFW0YKK7',1,'short','Quel sigle désigne la couverture sanitaire universelle ?',2,NULL,'[\"CSU\"]','CSU : couverture sanitaire universelle.','2026-12-12 14:34:27','2026-12-12 14:34:27');
/*!40000 ALTER TABLE `course_questions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `course_quiz_attempts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `course_quiz_attempts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `quiz_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `questions` json NOT NULL COMMENT 'Questions tirées et ordre des réponses',
  `answers` json DEFAULT NULL,
  `review` json DEFAULT NULL COMMENT 'Points et commentaires du formateur par question rédigée',
  `score` int unsigned DEFAULT NULL,
  `max_score` int unsigned DEFAULT NULL,
  `percent` tinyint unsigned DEFAULT NULL,
  `passed` tinyint(1) DEFAULT NULL,
  `started_at` datetime NOT NULL,
  `expires_at` datetime DEFAULT NULL,
  `submitted_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `course_quiz_attempts_ulid_unique` (`ulid`),
  KEY `course_quiz_attempts_user_id_foreign` (`user_id`),
  KEY `course_quiz_attempts_quiz_id_user_id_index` (`quiz_id`,`user_id`),
  CONSTRAINT `course_quiz_attempts_quiz_id_foreign` FOREIGN KEY (`quiz_id`) REFERENCES `course_quizzes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `course_quiz_attempts_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `course_quiz_attempts` WRITE;
/*!40000 ALTER TABLE `course_quiz_attempts` DISABLE KEYS */;
/*!40000 ALTER TABLE `course_quiz_attempts` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `course_quiz_question`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `course_quiz_question` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `quiz_id` bigint unsigned NOT NULL,
  `question_id` bigint unsigned NOT NULL,
  `position` int unsigned NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `course_quiz_question_quiz_id_question_id_unique` (`quiz_id`,`question_id`),
  KEY `course_quiz_question_question_id_foreign` (`question_id`),
  CONSTRAINT `course_quiz_question_question_id_foreign` FOREIGN KEY (`question_id`) REFERENCES `course_questions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `course_quiz_question_quiz_id_foreign` FOREIGN KEY (`quiz_id`) REFERENCES `course_quizzes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `course_quiz_question` WRITE;
/*!40000 ALTER TABLE `course_quiz_question` DISABLE KEYS */;
INSERT INTO `course_quiz_question` VALUES (1,1,1,1),(2,1,2,2),(3,1,3,3),(4,1,4,4),(5,1,5,5);
/*!40000 ALTER TABLE `course_quiz_question` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `course_quizzes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `course_quizzes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `course_id` bigint unsigned NOT NULL,
  `lesson_id` bigint unsigned NOT NULL,
  `instructions` text COLLATE utf8mb4_unicode_ci,
  `pass_percent` tinyint unsigned NOT NULL DEFAULT '70',
  `max_attempts` smallint unsigned DEFAULT NULL COMMENT 'null = illimité',
  `time_limit_minutes` smallint unsigned DEFAULT NULL,
  `question_order` varchar(12) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'defined',
  `layout` varchar(8) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'single',
  `hide_previous` tinyint(1) NOT NULL DEFAULT '0',
  `hide_question_number` tinyint(1) NOT NULL DEFAULT '0',
  `shuffle_answers` tinyint(1) NOT NULL DEFAULT '0',
  `draw_count` smallint unsigned DEFAULT NULL COMMENT 'Tirage aléatoire de N questions',
  `show_answers` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'after_submit',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `course_quizzes_ulid_unique` (`ulid`),
  UNIQUE KEY `course_quizzes_lesson_id_unique` (`lesson_id`),
  KEY `course_quizzes_course_id_foreign` (`course_id`),
  CONSTRAINT `course_quizzes_course_id_foreign` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `course_quizzes_lesson_id_foreign` FOREIGN KEY (`lesson_id`) REFERENCES `course_lessons` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `course_quizzes` WRITE;
/*!40000 ALTER TABLE `course_quizzes` DISABLE KEYS */;
INSERT INTO `course_quizzes` VALUES (1,'01M9NATEW141Y7B6W0X9XRNYWF',1,6,'<p>5 questions, 15 minutes, note de passage 70 %. Trois tentatives.</p>',70,3,15,'defined','single',0,0,1,NULL,'after_submit','2026-12-12 14:34:27','2026-12-12 14:34:27'),(3,'01M9V3FE2MYP2244S5R5DDH5DS',6,17,NULL,70,3,NULL,'defined','single',0,0,0,NULL,'after_submit','2026-12-14 20:21:32','2026-12-14 20:21:32');
/*!40000 ALTER TABLE `course_quizzes` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `course_reviews`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `course_reviews` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `course_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `rating` tinyint unsigned NOT NULL,
  `comment` text COLLATE utf8mb4_unicode_ci,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `course_reviews_course_id_user_id_unique` (`course_id`,`user_id`),
  UNIQUE KEY `course_reviews_ulid_unique` (`ulid`),
  KEY `course_reviews_user_id_foreign` (`user_id`),
  KEY `course_reviews_status_index` (`status`),
  CONSTRAINT `course_reviews_course_id_foreign` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `course_reviews_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `course_reviews` WRITE;
/*!40000 ALTER TABLE `course_reviews` DISABLE KEYS */;
/*!40000 ALTER TABLE `course_reviews` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `course_submissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `course_submissions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `assignment_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `content` text COLLATE utf8mb4_unicode_ci,
  `files` json DEFAULT NULL COMMENT 'Fichiers sur disque privé, noms aléatoires',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'submitted',
  `attempt` tinyint unsigned NOT NULL DEFAULT '1',
  `is_late` tinyint(1) NOT NULL DEFAULT '0',
  `score` tinyint unsigned DEFAULT NULL,
  `passed` tinyint(1) DEFAULT NULL,
  `feedback` text COLLATE utf8mb4_unicode_ci,
  `graded_by` bigint unsigned DEFAULT NULL,
  `submitted_at` datetime NOT NULL,
  `graded_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `course_submissions_assignment_id_user_id_unique` (`assignment_id`,`user_id`),
  UNIQUE KEY `course_submissions_ulid_unique` (`ulid`),
  KEY `course_submissions_user_id_foreign` (`user_id`),
  KEY `course_submissions_graded_by_foreign` (`graded_by`),
  KEY `course_submissions_status_index` (`status`),
  CONSTRAINT `course_submissions_assignment_id_foreign` FOREIGN KEY (`assignment_id`) REFERENCES `course_assignments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `course_submissions_graded_by_foreign` FOREIGN KEY (`graded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `course_submissions_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `course_submissions` WRITE;
/*!40000 ALTER TABLE `course_submissions` DISABLE KEYS */;
/*!40000 ALTER TABLE `course_submissions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `course_wishlists`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `course_wishlists` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `course_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `course_wishlists_course_id_user_id_unique` (`course_id`,`user_id`),
  KEY `course_wishlists_user_id_foreign` (`user_id`),
  CONSTRAINT `course_wishlists_course_id_foreign` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `course_wishlists_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `course_wishlists` WRITE;
/*!40000 ALTER TABLE `course_wishlists` DISABLE KEYS */;
/*!40000 ALTER TABLE `course_wishlists` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `courses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `courses` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(170) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subtitle` varchar(250) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` longtext COLLATE utf8mb4_unicode_ci COMMENT 'HTML filtré par Purify',
  `objectives` json DEFAULT NULL,
  `prerequisites` text COLLATE utf8mb4_unicode_ci,
  `audience` text COLLATE utf8mb4_unicode_ci,
  `visual_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `intro_video_url` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `category_id` bigint unsigned DEFAULT NULL,
  `level` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'beginner',
  `language` char(2) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'fr',
  `duration_minutes` int unsigned DEFAULT NULL,
  `price` int unsigned NOT NULL DEFAULT '0' COMMENT 'FCFA ; 0 = gratuit',
  `compare_at_price` int unsigned DEFAULT NULL COMMENT 'Prix barré affiché',
  `currency` char(3) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'XOF',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `is_featured` tinyint(1) NOT NULL DEFAULT '0',
  `cohort_ulid` char(26) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Cours réservé aux inscrits de cette cohorte (module Programmes)',
  `access_days` smallint unsigned DEFAULT NULL COMMENT 'null = accès illimité',
  `require_all_lessons` tinyint(1) NOT NULL DEFAULT '1',
  `require_quizzes` tinyint(1) NOT NULL DEFAULT '1',
  `require_assignments` tinyint(1) NOT NULL DEFAULT '1',
  `recognition` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'certificate',
  `certificate_template_ulid` char(26) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `review_note` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Motif du dernier refus de publication',
  `submitted_at` datetime DEFAULT NULL,
  `published_at` datetime DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `is_sequential` tinyint(1) NOT NULL DEFAULT '0' COMMENT 'Leçons à suivre dans l’ordre',
  `faq` json DEFAULT NULL COMMENT '[{question, answer}]',
  PRIMARY KEY (`id`),
  UNIQUE KEY `courses_ulid_unique` (`ulid`),
  UNIQUE KEY `courses_slug_unique` (`slug`),
  KEY `courses_category_id_foreign` (`category_id`),
  KEY `courses_created_by_foreign` (`created_by`),
  KEY `courses_level_index` (`level`),
  KEY `courses_status_index` (`status`),
  KEY `courses_is_featured_index` (`is_featured`),
  KEY `courses_cohort_ulid_index` (`cohort_ulid`),
  CONSTRAINT `courses_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `course_categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `courses_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `courses` WRITE;
/*!40000 ALTER TABLE `courses` DISABLE KEYS */;
INSERT INTO `courses` VALUES (1,'01M9NATEMFWY0FDZ1AJEGWEZD9','Introduction à la protection sociale','introduction-a-la-protection-sociale','Assurance, assistance, services sociaux : comprendre qui est couvert, par qui et pourquoi, en Afrique de l’Ouest.','<p>Ce cours d’initiation pose le vocabulaire de la protection sociale et de la couverture sanitaire universelle (CSU). Il s’adresse aux agents de mutuelles, de caisses de sécurité sociale, d’ONG et aux étudiants.</p><p>Vous apprendrez à distinguer les grands mécanismes, à situer la mutualité sociale dans le cadre du règlement n°07/2009/CM/UEMOA et à repérer les priorités de votre pays.</p>','[\"Maîtriser le vocabulaire : assurance, assistance, services sociaux\", \"Savoir qui est couvert et pourquoi\", \"Situer la mutuelle sociale dans le règlement n°07/2009/CM/UEMOA\", \"Cartographier le système de son pays et en dégager les priorités\"]','Aucun prérequis. Une connexion Internet suffit.','Agents et élus de mutuelles, personnels de caisses et d’organismes de gestion de l’AMU, ONG, étudiants.',NULL,'https://www.youtube.com/watch?v=aqz-KE-bpKQ',2,'beginner','fr',150,0,NULL,'XOF','published',1,NULL,NULL,1,1,1,'certificate',NULL,NULL,NULL,'2026-12-12 14:34:27',NULL,'2026-12-12 14:34:27','2026-12-12 14:34:27',NULL,0,NULL),(2,'01M9NATF1YKE0W1SFXK9XQK36Z','Accueil patient en officine','accueil-patient-en-officine','Accueillir, écouter et fidéliser le patient au comptoir : les gestes et les mots qui font la différence.','<p>Formation en autonomie pour les titulaires, assistants, préparateurs, caissiers et personnels d’accueil des pharmacies (offre pharmacies, catalogue 2027).</p>','[\"Saluer et prendre en charge chaque patient en moins de 5 secondes\", \"Pratiquer l’écoute active et reformuler sans juger\", \"Gérer une réclamation et fidéliser le patient\"]','Aucun.','Personnel des officines et structures de santé.',NULL,NULL,4,'beginner','fr',240,25000,35000,'XOF','published',0,NULL,365,1,1,1,'attendance',NULL,NULL,NULL,'2026-12-12 14:34:27',NULL,'2026-12-12 14:34:27','2026-12-12 14:34:27',NULL,0,NULL),(3,'01M9NATF3WZG0QETZ7Q0GGWCYW','Ressources de la cohorte PCMS : comptabilité des mutuelles sociales','ressources-de-la-cohorte-pcms','Supports, exercices et quiz d’entraînement réservés aux inscrits du certificat PCMS.','<p>Espace de cours en autonomie qui accompagne les séances en direct du certificat PCMS.</p>','[\"Tenir la comptabilité conformément au PCMS\", \"Repérer et corriger les erreurs d’imputation\"]',NULL,NULL,NULL,NULL,3,'intermediate','fr',120,0,NULL,'XOF','published',0,'01M9NAT97HVKZ890DSR7GJRJC6',NULL,1,1,1,'certificate',NULL,NULL,NULL,'2026-12-12 14:34:27',NULL,'2026-12-12 14:34:27','2026-12-12 14:34:27',NULL,0,NULL),(4,'01M9TJ9WVDHX9SK3W0E908BWA1','Exemple : gérer une mutuelle de santé','exemple-gerer-une-mutuelle-de-sante',NULL,NULL,'[]',NULL,NULL,NULL,NULL,NULL,'beginner','fr',NULL,0,NULL,'XOF','draft',0,NULL,NULL,1,1,1,'certificate',NULL,NULL,NULL,NULL,1,'2026-12-14 15:21:25','2026-12-14 15:21:25',NULL,0,NULL),(6,'01M9TP1F41BW5BX548NP21AQ33','test','test',NULL,NULL,'[]',NULL,NULL,NULL,NULL,NULL,'beginner','fr',NULL,10000,NULL,'XOF','published',0,NULL,NULL,1,1,1,'certificate',NULL,NULL,NULL,'2026-12-14 18:41:38',1,'2026-12-14 16:26:43','2026-12-14 19:43:07',NULL,0,'[]');
/*!40000 ALTER TABLE `courses` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `crm_contacts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `crm_contacts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `organization_id` bigint unsigned NOT NULL,
  `name` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(190) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_primary` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `crm_contacts_ulid_unique` (`ulid`),
  KEY `crm_contacts_organization_id_foreign` (`organization_id`),
  CONSTRAINT `crm_contacts_organization_id_foreign` FOREIGN KEY (`organization_id`) REFERENCES `crm_organizations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `crm_contacts` WRITE;
/*!40000 ALTER TABLE `crm_contacts` DISABLE KEYS */;
INSERT INTO `crm_contacts` VALUES (1,'01M9NATFB62SNF8WS5QEB383KE',1,'Salimata Ouédraogo','Présidente du conseil','+226 70 11 22 33','contact@wend-panga.example',1,'2026-12-12 14:34:28','2026-12-12 14:34:28'),(2,'01M9NATFBHVBHA59JZ50AY239N',2,'Dr Ibrahim Traoré','Pharmacien titulaire','+226 76 44 55 66','progres.pharma@example.com',1,'2026-12-12 14:34:28','2026-12-12 14:34:28'),(3,'01M9NATFBVDMHVFW3DJJQGV1PG',3,'Mariam Zongo','Directrice adjointe','+226 25 30 40 50','dps.centre@example.com',1,'2026-12-12 14:34:28','2026-12-12 14:34:28'),(4,'01M9NATFC5AZAS9YJA9351NPTC',4,'Paul Kaboré','Responsable administratif et financier','+226 78 90 12 34','raf@faso-distribution.example',1,'2026-12-12 14:34:28','2026-12-12 14:34:28');
/*!40000 ALTER TABLE `crm_contacts` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `crm_counters`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `crm_counters` (
  `key` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` int unsigned NOT NULL DEFAULT '0',
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `crm_counters` WRITE;
/*!40000 ALTER TABLE `crm_counters` DISABLE KEYS */;
INSERT INTO `crm_counters` VALUES ('quote.2026',2);
/*!40000 ALTER TABLE `crm_counters` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `crm_interactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `crm_interactions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `opportunity_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `kind` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'note',
  `body` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `occurred_at` datetime NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `crm_interactions_opportunity_id_foreign` (`opportunity_id`),
  KEY `crm_interactions_user_id_foreign` (`user_id`),
  CONSTRAINT `crm_interactions_opportunity_id_foreign` FOREIGN KEY (`opportunity_id`) REFERENCES `crm_opportunities` (`id`) ON DELETE CASCADE,
  CONSTRAINT `crm_interactions_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `crm_interactions` WRITE;
/*!40000 ALTER TABLE `crm_interactions` DISABLE KEYS */;
INSERT INTO `crm_interactions` VALUES (1,1,NULL,'note','Opportunité enregistrée.','2026-12-02 14:34:28','2026-12-12 14:34:28','2026-12-12 14:34:28'),(2,2,NULL,'note','Opportunité enregistrée.','2026-12-02 14:34:28','2026-12-12 14:34:28','2026-12-12 14:34:28'),(3,3,NULL,'note','Opportunité enregistrée.','2026-12-02 14:34:28','2026-12-12 14:34:28','2026-12-12 14:34:28'),(4,4,NULL,'note','Opportunité enregistrée.','2026-12-02 14:34:28','2026-12-12 14:34:28','2026-12-12 14:34:28'),(5,5,NULL,'note','Opportunité enregistrée.','2026-12-02 14:34:28','2026-12-12 14:34:28','2026-12-12 14:34:28'),(6,6,NULL,'note','Opportunité enregistrée.','2026-12-02 14:34:28','2026-12-12 14:34:28','2026-12-12 14:34:28'),(7,1,NULL,'note','Devis DEV-2026-0002 accepté en ligne par Salimata Ouédraogo.','2026-12-12 14:34:28','2026-12-12 14:34:28','2026-12-12 14:34:28');
/*!40000 ALTER TABLE `crm_interactions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `crm_mission_deliverables`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `crm_mission_deliverables` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mission_id` bigint unsigned NOT NULL,
  `step_id` bigint unsigned DEFAULT NULL,
  `name` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mime` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `size` bigint unsigned NOT NULL DEFAULT '0',
  `uploaded_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `crm_mission_deliverables_ulid_unique` (`ulid`),
  KEY `crm_mission_deliverables_mission_id_foreign` (`mission_id`),
  KEY `crm_mission_deliverables_step_id_foreign` (`step_id`),
  KEY `crm_mission_deliverables_uploaded_by_foreign` (`uploaded_by`),
  CONSTRAINT `crm_mission_deliverables_mission_id_foreign` FOREIGN KEY (`mission_id`) REFERENCES `crm_missions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `crm_mission_deliverables_step_id_foreign` FOREIGN KEY (`step_id`) REFERENCES `crm_mission_steps` (`id`) ON DELETE SET NULL,
  CONSTRAINT `crm_mission_deliverables_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `crm_mission_deliverables` WRITE;
/*!40000 ALTER TABLE `crm_mission_deliverables` DISABLE KEYS */;
/*!40000 ALTER TABLE `crm_mission_deliverables` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `crm_mission_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `crm_mission_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `mission_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `body` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `crm_mission_logs_mission_id_foreign` (`mission_id`),
  KEY `crm_mission_logs_user_id_foreign` (`user_id`),
  CONSTRAINT `crm_mission_logs_mission_id_foreign` FOREIGN KEY (`mission_id`) REFERENCES `crm_missions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `crm_mission_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `crm_mission_logs` WRITE;
/*!40000 ALTER TABLE `crm_mission_logs` DISABLE KEYS */;
INSERT INTO `crm_mission_logs` VALUES (1,1,NULL,'Mission créée à l’acceptation du devis DEV-2026-0002.','2026-12-12 14:34:28','2026-12-12 14:34:28'),(2,1,NULL,'Diagnostic terminé : trois axes de formation retenus.','2026-12-12 14:34:28','2026-12-12 14:34:28');
/*!40000 ALTER TABLE `crm_mission_logs` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `crm_mission_steps`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `crm_mission_steps` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `mission_id` bigint unsigned NOT NULL,
  `position` tinyint unsigned NOT NULL,
  `title` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `due_on` date DEFAULT NULL,
  `done_at` datetime DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `crm_mission_steps_mission_id_position_unique` (`mission_id`,`position`),
  CONSTRAINT `crm_mission_steps_mission_id_foreign` FOREIGN KEY (`mission_id`) REFERENCES `crm_missions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `crm_mission_steps` WRITE;
/*!40000 ALTER TABLE `crm_mission_steps` DISABLE KEYS */;
INSERT INTO `crm_mission_steps` VALUES (1,1,1,'Écoute',NULL,'2026-12-12 14:34:28','Entretien de cadrage réalisé avec la présidente.','2026-12-12 14:34:28','2026-12-12 14:34:28'),(2,1,2,'Diagnostic',NULL,'2026-12-12 14:34:28',NULL,'2026-12-12 14:34:28','2026-12-12 14:34:28'),(3,1,3,'Plan d’action',NULL,NULL,NULL,'2026-12-12 14:34:28','2026-12-12 14:34:28'),(4,1,4,'Accompagnement',NULL,NULL,NULL,'2026-12-12 14:34:28','2026-12-12 14:34:28'),(5,1,5,'Mesure',NULL,NULL,NULL,'2026-12-12 14:34:28','2026-12-12 14:34:28');
/*!40000 ALTER TABLE `crm_mission_steps` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `crm_missions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `crm_missions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `organization_id` bigint unsigned NOT NULL,
  `quote_id` bigint unsigned DEFAULT NULL,
  `title` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'planned',
  `manager_id` bigint unsigned DEFAULT NULL,
  `starts_on` date DEFAULT NULL,
  `ends_on` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `crm_missions_ulid_unique` (`ulid`),
  UNIQUE KEY `crm_missions_quote_id_unique` (`quote_id`),
  KEY `crm_missions_organization_id_foreign` (`organization_id`),
  KEY `crm_missions_manager_id_foreign` (`manager_id`),
  KEY `crm_missions_status_index` (`status`),
  CONSTRAINT `crm_missions_manager_id_foreign` FOREIGN KEY (`manager_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `crm_missions_organization_id_foreign` FOREIGN KEY (`organization_id`) REFERENCES `crm_organizations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `crm_missions_quote_id_foreign` FOREIGN KEY (`quote_id`) REFERENCES `crm_quotes` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `crm_missions` WRITE;
/*!40000 ALTER TABLE `crm_missions` DISABLE KEYS */;
INSERT INTO `crm_missions` VALUES (1,'01M9NATFM59ZS2SAGB8EVM227S',1,2,'Formation des gestionnaires','in_progress',NULL,'2026-11-22','2027-02-10','2026-12-12 14:34:28','2026-12-12 14:34:28');
/*!40000 ALTER TABLE `crm_missions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `crm_opportunities`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `crm_opportunities` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `organization_id` bigint unsigned NOT NULL,
  `quote_request_id` bigint unsigned DEFAULT NULL COMMENT 'Demande du module Site (sans clé étrangère)',
  `title` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'new',
  `source` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'site',
  `owner_id` bigint unsigned DEFAULT NULL,
  `participants` int unsigned DEFAULT NULL,
  `amount_estimate` bigint unsigned DEFAULT NULL,
  `formula_slug` varchar(160) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `meeting_at` datetime DEFAULT NULL,
  `lost_reason` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `closed_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `crm_opportunities_ulid_unique` (`ulid`),
  UNIQUE KEY `crm_opportunities_quote_request_id_unique` (`quote_request_id`),
  KEY `crm_opportunities_organization_id_foreign` (`organization_id`),
  KEY `crm_opportunities_owner_id_foreign` (`owner_id`),
  KEY `crm_opportunities_status_index` (`status`),
  CONSTRAINT `crm_opportunities_organization_id_foreign` FOREIGN KEY (`organization_id`) REFERENCES `crm_organizations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `crm_opportunities_owner_id_foreign` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `crm_opportunities` WRITE;
/*!40000 ALTER TABLE `crm_opportunities` DISABLE KEYS */;
INSERT INTO `crm_opportunities` VALUES (1,'01M9NATFCTTYY1V8X88E1S4A7N',1,NULL,'Formation des gestionnaires de la mutuelle','won','site',NULL,24,1800000,NULL,NULL,NULL,NULL,NULL,'2026-12-12 14:34:28','2026-12-12 14:34:28','2026-12-12 14:34:28'),(2,'01M9NATFDFFECKYRXP4XYWRFVG',2,NULL,'Accompagnement de l’officine : tiers payant','quote_sent','whatsapp',NULL,6,950000,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-12 14:34:28','2026-12-12 14:34:28'),(3,'01M9NATFDSCXBZZKWFMMCPN3AD',3,NULL,'Renforcement des capacités des agents','meeting_planned','recommandation',NULL,40,3200000,NULL,NULL,NULL,'2026-12-15 10:00:00',NULL,NULL,'2026-12-12 14:34:28','2026-12-12 14:34:28'),(4,'01M9NATFE32SNBTV8CQEK3MK46',4,NULL,'Certificat en comptabilité pour l’équipe finance','contacted','salon',NULL,8,1200000,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-12 14:34:28','2026-12-12 14:34:28'),(5,'01M9NATFEC82JET1FNX95XVXZE',1,NULL,'Formation des élus de la mutuelle','new','site',NULL,15,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-12 14:34:28','2026-12-12 14:34:28'),(6,'01M9NATFEQ0TZB97P0EJ9WEG7E',4,NULL,'Coaching de l’équipe commerciale','lost','salon',NULL,12,800000,NULL,NULL,NULL,NULL,'Budget reporté à l’exercice suivant','2026-12-07 14:34:28','2026-12-12 14:34:28','2026-12-12 14:34:28');
/*!40000 ALTER TABLE `crm_opportunities` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `crm_organizations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `crm_organizations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `name` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sector` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `city` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(190) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `crm_organizations_ulid_unique` (`ulid`),
  KEY `crm_organizations_user_id_foreign` (`user_id`),
  KEY `crm_organizations_name_index` (`name`),
  CONSTRAINT `crm_organizations_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `crm_organizations` WRITE;
/*!40000 ALTER TABLE `crm_organizations` DISABLE KEYS */;
INSERT INTO `crm_organizations` VALUES (1,'01M9NATFAR7DNNNKZ3G757FB7Z',3,'Mutuelle Wend-Panga','mutual','Protection sociale','Ouagadougou','+226 70 11 22 33','contact@wend-panga.example',NULL,'2026-12-12 14:34:28','2026-12-12 14:34:28'),(2,'01M9NATFBB25M0DCG02QYX7JCF',NULL,'Pharmacie du Progrès','health','Santé et pharmacie','Bobo-Dioulasso','+226 76 44 55 66','progres.pharma@example.com',NULL,'2026-12-12 14:34:28','2026-12-12 14:34:28'),(3,'01M9NATFBPCY7A18V6TJX92JKT',NULL,'Direction de la protection sociale du Centre','social_protection','Organisme de protection sociale','Ouagadougou','+226 25 30 40 50','dps.centre@example.com',NULL,'2026-12-12 14:34:28','2026-12-12 14:34:28'),(4,'01M9NATFC19E9NN9XEBSR4K7A0',NULL,'Faso Distribution SARL','company','Commerce et distribution','Koudougou','+226 78 90 12 34','raf@faso-distribution.example',NULL,'2026-12-12 14:34:28','2026-12-12 14:34:28');
/*!40000 ALTER TABLE `crm_organizations` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `crm_quote_lines`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `crm_quote_lines` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `quote_id` bigint unsigned NOT NULL,
  `position` smallint unsigned NOT NULL DEFAULT '0',
  `description` varchar(400) COLLATE utf8mb4_unicode_ci NOT NULL,
  `quantity` int unsigned NOT NULL DEFAULT '1',
  `unit_price` bigint unsigned NOT NULL DEFAULT '0',
  `discount_percent` tinyint unsigned NOT NULL DEFAULT '0',
  `total` bigint unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `crm_quote_lines_quote_id_foreign` (`quote_id`),
  CONSTRAINT `crm_quote_lines_quote_id_foreign` FOREIGN KEY (`quote_id`) REFERENCES `crm_quotes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `crm_quote_lines` WRITE;
/*!40000 ALTER TABLE `crm_quote_lines` DISABLE KEYS */;
INSERT INTO `crm_quote_lines` VALUES (1,1,0,'Diagnostic du circuit de facturation du tiers payant',2,150000,0,300000,'2026-12-12 14:34:28','2026-12-12 14:34:28'),(2,1,1,'Formation de l’équipe officinale (journée)',3,200000,10,540000,'2026-12-12 14:34:28','2026-12-12 14:34:28'),(3,2,0,'Programme de formation en gestion mutualiste (24 participants)',24,75000,0,1800000,'2026-12-12 14:34:28','2026-12-12 14:34:28');
/*!40000 ALTER TABLE `crm_quote_lines` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `crm_quotes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `crm_quotes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `number` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `organization_id` bigint unsigned NOT NULL,
  `opportunity_id` bigint unsigned DEFAULT NULL,
  `title` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `tax_rate_bp` int unsigned NOT NULL DEFAULT '0',
  `subtotal_amount` bigint unsigned NOT NULL DEFAULT '0',
  `tax_amount` bigint unsigned NOT NULL DEFAULT '0',
  `total_amount` bigint unsigned NOT NULL DEFAULT '0',
  `valid_until` date NOT NULL,
  `terms` text COLLATE utf8mb4_unicode_ci,
  `sent_at` datetime DEFAULT NULL,
  `decided_at` datetime DEFAULT NULL,
  `decided_by_name` varchar(160) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `decided_ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `refusal_reason` varchar(1000) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `crm_quotes_ulid_unique` (`ulid`),
  UNIQUE KEY `crm_quotes_number_unique` (`number`),
  UNIQUE KEY `crm_quotes_token_unique` (`token`),
  KEY `crm_quotes_organization_id_foreign` (`organization_id`),
  KEY `crm_quotes_opportunity_id_foreign` (`opportunity_id`),
  KEY `crm_quotes_created_by_foreign` (`created_by`),
  KEY `crm_quotes_status_index` (`status`),
  CONSTRAINT `crm_quotes_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `crm_quotes_opportunity_id_foreign` FOREIGN KEY (`opportunity_id`) REFERENCES `crm_opportunities` (`id`) ON DELETE SET NULL,
  CONSTRAINT `crm_quotes_organization_id_foreign` FOREIGN KEY (`organization_id`) REFERENCES `crm_organizations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `crm_quotes` WRITE;
/*!40000 ALTER TABLE `crm_quotes` DISABLE KEYS */;
INSERT INTO `crm_quotes` VALUES (1,'01M9NATFGT6GG56Z5TNT0T1AQK','DEV-2026-0001','P6QUenOYoUbhYuWpPiqsq8ZhSdXPFzejUzuIHUl5CaF3f5fo',2,2,'Accompagnement tiers payant','sent',0,840000,0,840000,'2027-01-11','Paiement : 50 % à la commande, solde à la livraison.','2026-12-12 14:34:28',NULL,NULL,NULL,NULL,NULL,'2026-12-12 14:34:28','2026-12-12 14:34:28'),(2,'01M9NATFJ9V56FVAEXGB2HPT1Y','DEV-2026-0002','4N3RNgoE92RKoYfEi7IxsIharPm3ebR9N5K9shltGI8LjEBh',1,1,'Formation des gestionnaires','accepted',0,1800000,0,1800000,'2027-01-11','Paiement : 50 % à la commande, solde à la livraison.','2026-12-12 14:34:28','2026-12-12 14:34:28','Salimata Ouédraogo','127.0.0.1',NULL,NULL,'2026-12-12 14:34:28','2026-12-12 14:34:28');
/*!40000 ALTER TABLE `crm_quotes` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `crm_tasks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `crm_tasks` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `opportunity_id` bigint unsigned NOT NULL,
  `assigned_to` bigint unsigned DEFAULT NULL,
  `title` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `due_on` date DEFAULT NULL,
  `done_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `crm_tasks_opportunity_id_foreign` (`opportunity_id`),
  KEY `crm_tasks_assigned_to_foreign` (`assigned_to`),
  KEY `crm_tasks_due_on_index` (`due_on`),
  CONSTRAINT `crm_tasks_assigned_to_foreign` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `crm_tasks_opportunity_id_foreign` FOREIGN KEY (`opportunity_id`) REFERENCES `crm_opportunities` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `crm_tasks` WRITE;
/*!40000 ALTER TABLE `crm_tasks` DISABLE KEYS */;
INSERT INTO `crm_tasks` VALUES (1,4,NULL,'Relancer pour fixer l’entretien de cadrage','2026-12-14',NULL,'2026-12-12 14:34:28','2026-12-12 14:34:28');
/*!40000 ALTER TABLE `crm_tasks` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `diagnostic_evaluators`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `diagnostic_evaluators` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `diagnostic_id` bigint unsigned NOT NULL,
  `name` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(190) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `kind` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `responded_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `diagnostic_evaluators_ulid_unique` (`ulid`),
  KEY `diagnostic_evaluators_diagnostic_id_foreign` (`diagnostic_id`),
  CONSTRAINT `diagnostic_evaluators_diagnostic_id_foreign` FOREIGN KEY (`diagnostic_id`) REFERENCES `diagnostics` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `diagnostic_evaluators` WRITE;
/*!40000 ALTER TABLE `diagnostic_evaluators` DISABLE KEYS */;
INSERT INTO `diagnostic_evaluators` VALUES (1,'01M9NATFWQ8178TG6YPSRH8K3E',1,'Responsable',NULL,'internal','2026-12-12 14:34:28','2026-12-12 14:34:28','2026-12-12 14:34:28'),(2,'01M9NATFZXYCBN47DQ4Z7FQQR5',1,'Préparatrice',NULL,'internal','2026-12-12 14:34:28','2026-12-12 14:34:28','2026-12-12 14:34:28'),(3,'01M9NATG1DEVR4X6WPK0SN5JC2',1,'Patient fidèle',NULL,'external','2026-12-12 14:34:28','2026-12-12 14:34:28','2026-12-12 14:34:28'),(4,'01M9NATG42ZW3Y53V9RSKX9RR5',1,'Fournisseur',NULL,'external','2026-12-12 14:34:28','2026-12-12 14:34:28','2026-12-12 14:34:28');
/*!40000 ALTER TABLE `diagnostic_evaluators` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `diagnostic_responses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `diagnostic_responses` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `diagnostic_id` bigint unsigned NOT NULL,
  `kind` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `scores` json NOT NULL,
  `answers` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `diagnostic_responses_diagnostic_id_foreign` (`diagnostic_id`),
  CONSTRAINT `diagnostic_responses_diagnostic_id_foreign` FOREIGN KEY (`diagnostic_id`) REFERENCES `diagnostics` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `diagnostic_responses` WRITE;
/*!40000 ALTER TABLE `diagnostic_responses` DISABLE KEYS */;
INSERT INTO `diagnostic_responses` VALUES (1,1,'internal','{\"a1\": 5, \"a2\": 4, \"c1\": 5, \"c2\": 4, \"c3\": 5, \"e1\": 4, \"e2\": 3, \"g1\": 3, \"g2\": 4}','[\"Le sérieux du conseil.\", \"Réduire l’attente aux heures de pointe.\"]','2026-12-12 14:34:28','2026-12-12 14:34:28'),(2,1,'internal','{\"a1\": 4, \"a2\": 3, \"c1\": 4, \"c2\": 4, \"c3\": 4, \"e1\": 3, \"e2\": 2, \"g1\": 3, \"g2\": 4}','[\"Une équipe soudée.\", \"Mieux organiser les réunions.\"]','2026-12-12 14:34:28','2026-12-12 14:34:28'),(3,1,'external','{\"a1\": 3, \"a2\": 2, \"c1\": 4, \"c2\": 3, \"c3\": 3, \"e1\": 3, \"e2\": 3, \"g1\": 2, \"g2\": 4}','[\"Le pharmacien prend le temps d’expliquer.\", \"Moins d’attente.\"]','2026-12-12 14:34:28','2026-12-12 14:34:28'),(4,1,'external','{\"a1\": 4, \"a2\": 3, \"c1\": 4, \"c2\": 4, \"c3\": 4, \"e1\": 4, \"e2\": 3, \"g1\": 3, \"g2\": 3}','[\"Paiement ponctuel.\", \"Commandes plus régulières.\"]','2026-12-12 14:34:28','2026-12-12 14:34:28');
/*!40000 ALTER TABLE `diagnostic_responses` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `diagnostic_templates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `diagnostic_templates` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sector` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `dimensions` json NOT NULL,
  `open_questions` json DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `diagnostic_templates_ulid_unique` (`ulid`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `diagnostic_templates` WRITE;
/*!40000 ALTER TABLE `diagnostic_templates` DISABLE KEYS */;
INSERT INTO `diagnostic_templates` VALUES (1,'01M9NATFTPCASXVSJ0EAPNSHFT','Pharmacie','Santé — officine','Diagnostic 360° d’une officine : accueil, conseil, gestion, management.','[{\"key\": \"accueil\", \"label\": \"Accueil et relation patient\", \"weight\": 2, \"criteria\": [{\"key\": \"a1\", \"label\": \"Le patient est salué et orienté dès son entrée\"}, {\"key\": \"a2\", \"label\": \"L’attente est maîtrisée et expliquée\"}]}, {\"key\": \"conseil\", \"label\": \"Conseil pharmaceutique\", \"weight\": 3, \"criteria\": [{\"key\": \"c1\", \"label\": \"Les posologies sont expliquées clairement\"}, {\"key\": \"c2\", \"label\": \"Le conseil est adapté à chaque patient\"}, {\"key\": \"c3\", \"label\": \"Les interactions sont vérifiées\"}]}, {\"key\": \"gestion\", \"label\": \"Gestion du stock et des ordonnances\", \"weight\": 2, \"criteria\": [{\"key\": \"g1\", \"label\": \"Les ruptures de stock sont rares\"}, {\"key\": \"g2\", \"label\": \"Les ordonnances sont traitées sans erreur\"}]}, {\"key\": \"equipe\", \"label\": \"Management et esprit d’équipe\", \"weight\": 1, \"criteria\": [{\"key\": \"e1\", \"label\": \"Les rôles sont clairs\"}, {\"key\": \"e2\", \"label\": \"Les réunions d’équipe sont régulières\"}]}]','[\"Quel est le point fort principal de la pharmacie ?\", \"Quelle amélioration apporterait le plus à vos patients ?\"]',1,'2026-12-12 14:34:28','2026-12-12 14:34:28');
/*!40000 ALTER TABLE `diagnostic_templates` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `diagnostics`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `diagnostics` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `template_id` bigint unsigned NOT NULL,
  `title` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `client_name` varchar(190) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `organization_id` bigint unsigned DEFAULT NULL,
  `mission_id` bigint unsigned DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `template_snapshot` json NOT NULL,
  `recommendations` json DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `diagnostics_ulid_unique` (`ulid`),
  KEY `diagnostics_template_id_foreign` (`template_id`),
  KEY `diagnostics_created_by_foreign` (`created_by`),
  KEY `diagnostics_organization_id_index` (`organization_id`),
  KEY `diagnostics_mission_id_index` (`mission_id`),
  CONSTRAINT `diagnostics_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `diagnostics_template_id_foreign` FOREIGN KEY (`template_id`) REFERENCES `diagnostic_templates` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `diagnostics` WRITE;
/*!40000 ALTER TABLE `diagnostics` DISABLE KEYS */;
INSERT INTO `diagnostics` VALUES (1,'01M9NATFVEZ9JG4KE4ZY8ERB97',1,'Diagnostic 360° — Pharmacie du Faso','Pharmacie du Faso',NULL,NULL,'completed','{\"name\": \"Pharmacie\", \"dimensions\": [{\"key\": \"accueil\", \"label\": \"Accueil et relation patient\", \"weight\": 2, \"criteria\": [{\"key\": \"a1\", \"label\": \"Le patient est salué et orienté dès son entrée\"}, {\"key\": \"a2\", \"label\": \"L’attente est maîtrisée et expliquée\"}]}, {\"key\": \"conseil\", \"label\": \"Conseil pharmaceutique\", \"weight\": 3, \"criteria\": [{\"key\": \"c1\", \"label\": \"Les posologies sont expliquées clairement\"}, {\"key\": \"c2\", \"label\": \"Le conseil est adapté à chaque patient\"}, {\"key\": \"c3\", \"label\": \"Les interactions sont vérifiées\"}]}, {\"key\": \"gestion\", \"label\": \"Gestion du stock et des ordonnances\", \"weight\": 2, \"criteria\": [{\"key\": \"g1\", \"label\": \"Les ruptures de stock sont rares\"}, {\"key\": \"g2\", \"label\": \"Les ordonnances sont traitées sans erreur\"}]}, {\"key\": \"equipe\", \"label\": \"Management et esprit d’équipe\", \"weight\": 1, \"criteria\": [{\"key\": \"e1\", \"label\": \"Les rôles sont clairs\"}, {\"key\": \"e2\", \"label\": \"Les réunions d’équipe sont régulières\"}]}], \"open_questions\": [\"Quel est le point fort principal de la pharmacie ?\", \"Quelle amélioration apporterait le plus à vos patients ?\"]}','[\"Écart de perception sur « Accueil et relation patient » : l’équipe interne note plus haut que les parties prenantes externes (1,00 point). Organiser un temps d’échange pour comprendre cette différence.\"]','2026-12-12 14:34:28',NULL,'2026-12-12 14:34:28','2026-12-12 14:34:28');
/*!40000 ALTER TABLE `diagnostics` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `impact_indicators`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `impact_indicators` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `unit` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `baseline` decimal(12,2) NOT NULL,
  `target` decimal(12,2) NOT NULL,
  `organization_id` bigint unsigned DEFAULT NULL,
  `mission_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `impact_indicators_ulid_unique` (`ulid`),
  KEY `impact_indicators_organization_id_index` (`organization_id`),
  KEY `impact_indicators_mission_id_index` (`mission_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `impact_indicators` WRITE;
/*!40000 ALTER TABLE `impact_indicators` DISABLE KEYS */;
INSERT INTO `impact_indicators` VALUES (1,'01M9NATGMDNJZ7DRQ6Z24771JG','Taux de patients satisfaits','%',52.00,85.00,NULL,NULL,'2026-12-12 14:34:29','2026-12-12 14:34:29');
/*!40000 ALTER TABLE `impact_indicators` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `impact_measurements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `impact_measurements` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `indicator_id` bigint unsigned NOT NULL,
  `measured_on` date NOT NULL,
  `value` decimal(12,2) NOT NULL,
  `note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `impact_measurements_indicator_id_foreign` (`indicator_id`),
  CONSTRAINT `impact_measurements_indicator_id_foreign` FOREIGN KEY (`indicator_id`) REFERENCES `impact_indicators` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `impact_measurements` WRITE;
/*!40000 ALTER TABLE `impact_measurements` DISABLE KEYS */;
INSERT INTO `impact_measurements` VALUES (1,1,'2026-09-12',52.00,NULL,'2026-12-12 14:34:29','2026-12-12 14:34:29'),(2,1,'2026-10-12',61.00,NULL,'2026-12-12 14:34:29','2026-12-12 14:34:29'),(3,1,'2026-11-12',70.00,NULL,'2026-12-12 14:34:29','2026-12-12 14:34:29'),(4,1,'2026-12-12',76.00,NULL,'2026-12-12 14:34:29','2026-12-12 14:34:29');
/*!40000 ALTER TABLE `impact_measurements` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `installments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `installments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `order_id` bigint unsigned NOT NULL,
  `sequence` tinyint unsigned NOT NULL,
  `label` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` bigint unsigned NOT NULL,
  `due_date` date NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `paid_at` timestamp NULL DEFAULT NULL,
  `reminded_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `installments_order_id_sequence_unique` (`order_id`,`sequence`),
  UNIQUE KEY `installments_ulid_unique` (`ulid`),
  KEY `installments_due_date_index` (`due_date`),
  KEY `installments_status_index` (`status`),
  CONSTRAINT `installments_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `installments` WRITE;
/*!40000 ALTER TABLE `installments` DISABLE KEYS */;
INSERT INTO `installments` VALUES (1,'01M9X84GMBSTD4EVPD8N7DJ7XZ',1,1,'Paiement comptant',10000,'2026-12-15','paid','2026-12-15 16:21:36',NULL,'2026-12-15 16:21:26','2026-12-15 16:21:36');
/*!40000 ALTER TABLE `installments` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `invoice_sequences`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `invoice_sequences` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `series` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `year` smallint unsigned NOT NULL,
  `last_number` int unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `invoice_sequences_series_year_unique` (`series`,`year`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `invoice_sequences` WRITE;
/*!40000 ALTER TABLE `invoice_sequences` DISABLE KEYS */;
INSERT INTO `invoice_sequences` VALUES (1,'PRA',2026,1,'2026-12-15 16:21:36','2026-12-15 16:21:36');
/*!40000 ALTER TABLE `invoice_sequences` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `invoices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `invoices` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `number` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `series` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `year` smallint unsigned NOT NULL,
  `sequence` int unsigned NOT NULL,
  `type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `order_id` bigint unsigned NOT NULL,
  `payment_id` bigint unsigned DEFAULT NULL,
  `refund_id` bigint unsigned DEFAULT NULL,
  `user_id` bigint unsigned NOT NULL,
  `currency` char(3) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'XOF',
  `subtotal_amount` bigint unsigned NOT NULL,
  `tax_rate_bp` int unsigned NOT NULL DEFAULT '0',
  `tax_amount` bigint unsigned NOT NULL,
  `total_amount` bigint unsigned NOT NULL,
  `lines` json NOT NULL,
  `billing` json NOT NULL,
  `seller` json NOT NULL,
  `notes` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `issued_at` timestamp NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `invoices_series_year_sequence_unique` (`series`,`year`,`sequence`),
  UNIQUE KEY `invoices_ulid_unique` (`ulid`),
  UNIQUE KEY `invoices_number_unique` (`number`),
  KEY `invoices_order_id_foreign` (`order_id`),
  KEY `invoices_payment_id_foreign` (`payment_id`),
  KEY `invoices_refund_id_foreign` (`refund_id`),
  KEY `invoices_user_id_foreign` (`user_id`),
  KEY `invoices_type_index` (`type`),
  KEY `invoices_issued_at_index` (`issued_at`),
  CONSTRAINT `invoices_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `invoices_payment_id_foreign` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `invoices_refund_id_foreign` FOREIGN KEY (`refund_id`) REFERENCES `refunds` (`id`) ON DELETE SET NULL,
  CONSTRAINT `invoices_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `invoices` WRITE;
/*!40000 ALTER TABLE `invoices` DISABLE KEYS */;
INSERT INTO `invoices` VALUES (1,'01M9X84T13Y343VK5XKH0TX3AP','PRA-2026-00001','PRA',2026,1,'invoice',1,1,NULL,4,'XOF',10000,0,0,10000,'[{\"label\": \"test\", \"total\": 10000, \"discount\": 0, \"quantity\": 1, \"unit_price\": 10000}]','{\"ifu\": null, \"city\": \"Ouagadougou\", \"name\": \"Awa Ouédraogo\", \"email\": \"apprenant@prime.test\", \"address\": \"ouaga 2000 , non loin de la mosquée de Kanazoé en partant vers le lycée Universalis après la station Petrofa à gauche\", \"country\": \"BF\", \"organization\": null}','{\"ifu\": \"à compléter\", \"rccm\": \"à compléter\", \"email\": \"aishabelem2022@gmail.com\", \"phone\": \"+226 66 37 94 84\", \"address\": \"Ouagadougou, Burkina Faso\", \"legal_name\": \"PRIME RISE ACADEMY\", \"tax_regime\": \"à compléter\"}',NULL,'2026-12-15 16:21:36','2026-12-15 16:21:36','2026-12-15 16:21:36');
/*!40000 ALTER TABLE `invoices` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `live_events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `live_events` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `provider` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `event_key` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `meeting_id` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'received',
  `error` text COLLATE utf8mb4_unicode_ci,
  `processed_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `live_events_event_key_unique` (`event_key`),
  KEY `live_events_type_index` (`type`),
  KEY `live_events_meeting_id_index` (`meeting_id`),
  KEY `live_events_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `live_events` WRITE;
/*!40000 ALTER TABLE `live_events` DISABLE KEYS */;
/*!40000 ALTER TABLE `live_events` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `live_meetings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `live_meetings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `cohort_session_id` bigint unsigned DEFAULT NULL,
  `course_lesson_id` bigint unsigned DEFAULT NULL,
  `provider` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `meeting_id` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `passcode` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ended_at` datetime DEFAULT NULL,
  `attendance_processed_at` datetime DEFAULT NULL,
  `recording_url` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Dernier lien posé par la synchronisation',
  `recording_synced_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `live_meetings_cohort_session_id_unique` (`cohort_session_id`),
  UNIQUE KEY `live_meetings_course_lesson_id_unique` (`course_lesson_id`),
  KEY `live_meetings_meeting_id_index` (`meeting_id`),
  CONSTRAINT `live_meetings_cohort_session_id_foreign` FOREIGN KEY (`cohort_session_id`) REFERENCES `cohort_sessions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `live_meetings_course_lesson_id_foreign` FOREIGN KEY (`course_lesson_id`) REFERENCES `course_lessons` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=49 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `live_meetings` WRITE;
/*!40000 ALTER TABLE `live_meetings` DISABLE KEYS */;
INSERT INTO `live_meetings` VALUES (1,49,NULL,'simulated','88936577569','47b782e6',NULL,NULL,NULL,NULL,'2026-12-14 14:25:57','2026-12-14 14:25:57'),(2,50,NULL,'simulated','82408563231','4c0690c2',NULL,NULL,NULL,NULL,'2026-12-14 14:25:57','2026-12-14 14:25:57'),(3,51,NULL,'simulated','86902775841','711cac1c',NULL,NULL,NULL,NULL,'2026-12-14 14:25:57','2026-12-14 14:25:57'),(4,52,NULL,'simulated','82267528367','db35efce',NULL,NULL,NULL,NULL,'2026-12-14 14:25:57','2026-12-14 14:25:57'),(5,53,NULL,'simulated','89894502198','4fbf88da',NULL,NULL,NULL,NULL,'2026-12-14 14:25:57','2026-12-14 14:25:57'),(6,54,NULL,'simulated','81351986371','39ee870d',NULL,NULL,NULL,NULL,'2026-12-14 14:25:57','2026-12-14 14:25:57'),(7,55,NULL,'simulated','88360714583','b0be8676',NULL,NULL,NULL,NULL,'2026-12-14 14:25:57','2026-12-14 14:25:57'),(8,56,NULL,'simulated','87924668944','f5a65fb1',NULL,NULL,NULL,NULL,'2026-12-14 14:25:57','2026-12-14 14:25:57'),(9,57,NULL,'simulated','87342796760','dfcd3968',NULL,NULL,NULL,NULL,'2026-12-14 14:25:57','2026-12-14 14:25:57'),(10,58,NULL,'simulated','83208321580','e62b1a6f',NULL,NULL,NULL,NULL,'2026-12-14 14:25:57','2026-12-14 14:25:57'),(11,59,NULL,'simulated','89433094636','a47dd654',NULL,NULL,NULL,NULL,'2026-12-14 14:25:57','2026-12-14 14:25:57'),(12,60,NULL,'simulated','83023042093','59c9b785',NULL,NULL,NULL,NULL,'2026-12-14 14:25:57','2026-12-14 14:25:57'),(13,61,NULL,'simulated','84620279395','1c2aa426',NULL,NULL,NULL,NULL,'2026-12-14 14:25:57','2026-12-14 14:25:57'),(14,62,NULL,'simulated','88185098209','6cd6cf55',NULL,NULL,NULL,NULL,'2026-12-14 14:25:57','2026-12-14 14:25:57'),(15,63,NULL,'simulated','86143410024','540e6a56',NULL,NULL,NULL,NULL,'2026-12-14 14:25:57','2026-12-14 14:25:57'),(16,64,NULL,'simulated','88055752393','daebd79d',NULL,NULL,NULL,NULL,'2026-12-14 14:25:57','2026-12-14 14:25:57'),(17,65,NULL,'simulated','88031546823','c6744d42',NULL,NULL,NULL,NULL,'2026-12-14 14:25:57','2026-12-14 14:25:57'),(18,66,NULL,'simulated','89542403302','ace9b301',NULL,NULL,NULL,NULL,'2026-12-14 14:25:57','2026-12-14 14:25:57'),(19,67,NULL,'simulated','83447259000','1fc1fa30',NULL,NULL,NULL,NULL,'2026-12-14 14:25:57','2026-12-14 14:25:57'),(20,68,NULL,'simulated','82705442092','1702021c',NULL,NULL,NULL,NULL,'2026-12-14 14:25:57','2026-12-14 14:25:57'),(21,69,NULL,'simulated','87037579514','bb665bc8',NULL,NULL,NULL,NULL,'2026-12-14 14:25:57','2026-12-14 14:25:57'),(22,70,NULL,'simulated','85386563460','d74938ab',NULL,NULL,NULL,NULL,'2026-12-14 14:25:57','2026-12-14 14:25:57'),(23,71,NULL,'simulated','84945855455','b232b62a',NULL,NULL,NULL,NULL,'2026-12-14 14:25:57','2026-12-14 14:25:57'),(24,72,NULL,'simulated','86140763412','c1e32e65',NULL,NULL,NULL,NULL,'2026-12-14 14:25:57','2026-12-14 14:25:57'),(25,25,NULL,'simulated','88151594996','d9ae886c',NULL,NULL,NULL,NULL,'2026-12-14 15:25:38','2026-12-14 15:25:38'),(26,26,NULL,'simulated','84926831937','e338f67f',NULL,NULL,NULL,NULL,'2026-12-14 15:25:38','2026-12-14 15:25:38'),(27,27,NULL,'simulated','82649339000','b22ed49b',NULL,NULL,NULL,NULL,'2026-12-14 15:25:38','2026-12-14 15:25:38'),(28,28,NULL,'simulated','89926326566','440b5980',NULL,NULL,NULL,NULL,'2026-12-14 15:25:38','2026-12-14 15:25:38'),(29,29,NULL,'simulated','86282590038','e21a353f',NULL,NULL,NULL,NULL,'2026-12-14 15:25:38','2026-12-14 15:25:38'),(30,30,NULL,'simulated','87646515996','5c4c638b',NULL,NULL,NULL,NULL,'2026-12-14 15:25:38','2026-12-14 15:25:38'),(31,31,NULL,'simulated','83125809794','ce5523c2',NULL,NULL,NULL,NULL,'2026-12-14 15:25:38','2026-12-14 15:25:38'),(32,32,NULL,'simulated','84080200462','cbc75f41',NULL,NULL,NULL,NULL,'2026-12-14 15:25:38','2026-12-14 15:25:38'),(33,33,NULL,'simulated','86442494407','a04804a8',NULL,NULL,NULL,NULL,'2026-12-14 15:25:38','2026-12-14 15:25:38'),(34,34,NULL,'simulated','86655577150','0b1a1fb1',NULL,NULL,NULL,NULL,'2026-12-14 15:25:38','2026-12-14 15:25:38'),(35,35,NULL,'simulated','83459986841','4a4bd149',NULL,NULL,NULL,NULL,'2026-12-14 15:25:38','2026-12-14 15:25:38'),(36,36,NULL,'simulated','83233548607','73dc7bcb',NULL,NULL,NULL,NULL,'2026-12-14 15:25:38','2026-12-14 15:25:38'),(37,37,NULL,'simulated','88401277143','3355b2e5',NULL,NULL,NULL,NULL,'2026-12-14 15:25:38','2026-12-14 15:25:38'),(38,38,NULL,'simulated','84132386635','620fc150',NULL,NULL,NULL,NULL,'2026-12-14 15:25:38','2026-12-14 15:25:38'),(39,39,NULL,'simulated','86991587141','1906853a',NULL,NULL,NULL,NULL,'2026-12-14 15:25:39','2026-12-14 15:25:39'),(40,40,NULL,'simulated','87196599728','41638c9a',NULL,NULL,NULL,NULL,'2026-12-14 15:25:39','2026-12-14 15:25:39'),(41,41,NULL,'simulated','83901240789','cb53483e',NULL,NULL,NULL,NULL,'2026-12-14 15:25:39','2026-12-14 15:25:39'),(42,42,NULL,'simulated','81290897869','3046c9d3',NULL,NULL,NULL,NULL,'2026-12-14 15:25:39','2026-12-14 15:25:39'),(43,43,NULL,'simulated','88223310213','2f050356',NULL,NULL,NULL,NULL,'2026-12-14 15:25:39','2026-12-14 15:25:39'),(44,44,NULL,'simulated','89372473545','905e0266',NULL,NULL,NULL,NULL,'2026-12-14 15:25:39','2026-12-14 15:25:39'),(45,45,NULL,'simulated','86633540578','90413041',NULL,NULL,NULL,NULL,'2026-12-14 15:25:39','2026-12-14 15:25:39'),(46,46,NULL,'simulated','89543428321','70df7eb2',NULL,NULL,NULL,NULL,'2026-12-14 15:25:39','2026-12-14 15:25:39'),(47,47,NULL,'simulated','82993574105','0516ae32',NULL,NULL,NULL,NULL,'2026-12-14 15:25:39','2026-12-14 15:25:39'),(48,48,NULL,'simulated','85627305310','51a6a81d',NULL,NULL,NULL,NULL,'2026-12-14 15:25:39','2026-12-14 15:25:39');
/*!40000 ALTER TABLE `live_meetings` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `live_participants`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `live_participants` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `cohort_session_id` bigint unsigned DEFAULT NULL,
  `course_lesson_id` bigint unsigned DEFAULT NULL,
  `identity` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Adresse e-mail en minuscules, sinon « nom: » + nom',
  `name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `minutes` smallint unsigned NOT NULL DEFAULT '0',
  `first_join_at` datetime DEFAULT NULL,
  `last_leave_at` datetime DEFAULT NULL,
  `matched_user_id` bigint unsigned DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending' COMMENT 'matched | pending | ignored',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `live_participants_cohort_session_id_identity_unique` (`cohort_session_id`,`identity`),
  UNIQUE KEY `live_participants_course_lesson_id_identity_unique` (`course_lesson_id`,`identity`),
  KEY `live_participants_matched_user_id_foreign` (`matched_user_id`),
  KEY `live_participants_status_index` (`status`),
  CONSTRAINT `live_participants_cohort_session_id_foreign` FOREIGN KEY (`cohort_session_id`) REFERENCES `cohort_sessions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `live_participants_course_lesson_id_foreign` FOREIGN KEY (`course_lesson_id`) REFERENCES `course_lessons` (`id`) ON DELETE CASCADE,
  CONSTRAINT `live_participants_matched_user_id_foreign` FOREIGN KEY (`matched_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `live_participants` WRITE;
/*!40000 ALTER TABLE `live_participants` DISABLE KEYS */;
/*!40000 ALTER TABLE `live_participants` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `mail_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `mail_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned DEFAULT NULL,
  `to` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `template_key` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `subject` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'queued',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `mail_logs_user_id_index` (`user_id`),
  KEY `mail_logs_template_key_index` (`template_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `mail_logs` WRITE;
/*!40000 ALTER TABLE `mail_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `mail_logs` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `mail_templates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `mail_templates` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `key` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `body` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `variables` json DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `mail_templates_key_unique` (`key`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `mail_templates` WRITE;
/*!40000 ALTER TABLE `mail_templates` DISABLE KEYS */;
INSERT INTO `mail_templates` VALUES (1,'welcome','Bienvenue','Bienvenue sur {{site}}','Bonjour {{prenom}},\n\nVotre compte est activé. Retrouvez vos formations, vos séances en direct et vos certificats dans votre espace : {{lien_espace}}\n\nÀ très vite,\nL\'équipe {{site}}','[\"prenom\", \"nom\", \"lien_espace\", \"site\"]',1,'2026-12-12 14:34:02','2026-12-12 14:34:02'),(2,'session_reminder_24h','Rappel de séance (24 h avant)','Demain : {{seance}} ({{programme}})','Bonjour {{prenom}},\n\nRappel : la séance « {{seance}} » de la cohorte {{cohorte}} a lieu le {{date}} à {{heure}} (GMT).\n\nLe lien de connexion est disponible dans votre espace apprenant, 15 minutes avant le début : {{lien_espace}}\n\n{{lien_whatsapp}}\n\nL\'équipe {{site}}','[\"prenom\", \"programme\", \"cohorte\", \"seance\", \"date\", \"heure\", \"lien_espace\", \"lien_whatsapp\", \"site\"]',1,'2026-12-12 14:34:02','2026-12-12 14:34:02'),(3,'session_reminder_1h','Rappel de séance (1 h avant)','Dans une heure : {{seance}}','Bonjour {{prenom}},\n\nLa séance « {{seance}} » commence à {{heure}} (GMT). Rejoignez-la depuis votre espace apprenant : {{lien_espace}}\n\n{{lien_whatsapp}}\n\nL\'équipe {{site}}','[\"prenom\", \"programme\", \"cohorte\", \"seance\", \"date\", \"heure\", \"lien_espace\", \"lien_whatsapp\", \"site\"]',1,'2026-12-12 14:34:02','2026-12-12 14:34:02'),(4,'session_rescheduled','Report de séance','Séance reportée : {{seance}}','Bonjour {{prenom}},\n\nLa séance « {{seance}} » de la cohorte {{cohorte}}, prévue le {{ancienne_date}}, est reportée au {{date}} à {{heure}} (GMT).\n\nVotre calendrier est à jour dans votre espace : {{lien_espace}}\n\nL\'équipe {{site}}','[\"prenom\", \"programme\", \"cohorte\", \"seance\", \"date\", \"heure\", \"lien_espace\", \"lien_whatsapp\", \"site\", \"ancienne_date\"]',1,'2026-12-12 14:34:02','2026-12-12 14:34:02'),(5,'support_reply','Réponse du support','Réponse à votre demande : {{sujet}}','Bonjour {{prenom}},\n\nL\'équipe support a répondu à votre demande « {{sujet}} ». Consultez la réponse dans votre espace : {{lien_espace}}\n\nL\'équipe {{site}}','[\"prenom\", \"sujet\", \"lien_espace\", \"site\"]',1,'2026-12-12 14:34:02','2026-12-12 14:34:02');
/*!40000 ALTER TABLE `mail_templates` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=36 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_12_11_000100_create_core_tables',1),(5,'2026_12_11_092527_create_permission_tables',1),(6,'2026_12_11_092530_create_activity_log_table',1),(7,'2026_12_11_092536_add_two_factor_columns_to_users_table',1),(8,'2026_12_11_092537_create_passkeys_table',1),(9,'2026_12_12_100100_create_programmes_tables',1),(10,'2026_12_12_200100_create_offres_tables',1),(11,'2026_12_12_300100_create_site_tables',1),(12,'2026_12_12_300200_seed_site_legal_pages',1),(13,'2026_12_12_400100_create_commerce_tables',1),(14,'2026_12_13_500100_create_cours_tables',1),(15,'2026_12_13_600100_create_certificats_tables',1),(16,'2026_12_14_700100_create_notifications_tables',1),(17,'2026_12_15_900100_create_crm_tables',1),(18,'2026_12_15_950100_create_organisation_tables',1),(19,'2026_12_16_a00100_create_liveclass_tables',1),(20,'2026_12_16_b00100_create_abonnements_tables',1),(21,'2026_12_17_c00001_create_builder_pages_tables',1),(22,'2026_12_17_c00002_create_builder_forms_tables',1),(23,'2026_12_17_c00003_create_builder_menus_media_redirects',1),(24,'2026_12_17_d00100_create_metier_tables',1),(25,'2026_12_18_e00001_create_ai_usage_logs_table',1),(26,'2026_12_14_000100_add_certificate_template_to_courses',2),(27,'2026_12_14_000200_add_design_to_certificate_templates',2),(28,'2026_12_14_000300_add_builder_fields_to_cours',3),(29,'2026_12_18_000100_add_must_change_password_to_users',4),(30,'2026_12_18_c00004_add_system_pages_and_templates',5),(31,'2026_12_14_000400_add_display_settings_to_quizzes',6),(32,'2026_12_14_000500_add_review_to_quiz_attempts',6),(33,'2026_12_19_000100_add_live_recording_to_lessons',7),(34,'2026_12_19_a00200_link_live_to_course_lessons',7),(35,'2026_12_20_000100_add_google_id_to_users',8);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `model_has_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `model_has_permissions` (
  `permission_id` bigint unsigned NOT NULL,
  `model_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `model_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`permission_id`,`model_id`,`model_type`),
  KEY `model_has_permissions_model_id_model_type_index` (`model_id`,`model_type`),
  CONSTRAINT `model_has_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `model_has_permissions` WRITE;
/*!40000 ALTER TABLE `model_has_permissions` DISABLE KEYS */;
/*!40000 ALTER TABLE `model_has_permissions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `model_has_roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `model_has_roles` (
  `role_id` bigint unsigned NOT NULL,
  `model_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `model_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`role_id`,`model_id`,`model_type`),
  KEY `model_has_roles_model_id_model_type_index` (`model_id`,`model_type`),
  CONSTRAINT `model_has_roles_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `model_has_roles` WRITE;
/*!40000 ALTER TABLE `model_has_roles` DISABLE KEYS */;
INSERT INTO `model_has_roles` VALUES (1,'App\\Models\\User',1),(3,'App\\Models\\User',2),(4,'App\\Models\\User',3),(5,'App\\Models\\User',4),(5,'App\\Models\\User',5),(5,'App\\Models\\User',6),(5,'App\\Models\\User',7);
/*!40000 ALTER TABLE `model_has_roles` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `modules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `modules` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `slug` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `enabled` tinyint(1) NOT NULL DEFAULT '1',
  `version` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `enabled_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `modules_slug_unique` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `modules` WRITE;
/*!40000 ALTER TABLE `modules` DISABLE KEYS */;
INSERT INTO `modules` VALUES (1,'metier',0,NULL,NULL,'2026-12-14 15:49:35','2026-12-14 15:49:35');
/*!40000 ALTER TABLE `modules` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `mystery_grids`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `mystery_grids` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sector` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sections` json NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `mystery_grids_ulid_unique` (`ulid`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `mystery_grids` WRITE;
/*!40000 ALTER TABLE `mystery_grids` DISABLE KEYS */;
INSERT INTO `mystery_grids` VALUES (1,'01M9NATG6Y80QXSJJ9A6XGBVJZ','Pharmacies — parcours patient','Santé — officine','[{\"key\": \"accueil\", \"label\": \"Accueil\", \"weight\": 2, \"criteria\": [{\"key\": \"ac1\", \"label\": \"Salutation dans les 30 secondes\", \"proof\": false, \"weight\": 1}, {\"key\": \"ac2\", \"label\": \"Sourire et écoute\", \"proof\": false, \"weight\": 1}, {\"key\": \"ac3\", \"label\": \"Tenue du personnel\", \"proof\": false, \"weight\": 1}]}, {\"key\": \"attente\", \"label\": \"Temps d’attente\", \"weight\": 1, \"criteria\": [{\"key\": \"at1\", \"label\": \"Attente inférieure à 5 minutes\", \"proof\": false, \"weight\": 1}, {\"key\": \"at2\", \"label\": \"Information en cas d’attente longue\", \"proof\": false, \"weight\": 1}]}, {\"key\": \"conseil\", \"label\": \"Conseil\", \"weight\": 3, \"criteria\": [{\"key\": \"co1\", \"label\": \"Questions sur les symptômes et allergies\", \"proof\": false, \"weight\": 1}, {\"key\": \"co2\", \"label\": \"Posologie expliquée\", \"proof\": false, \"weight\": 1}, {\"key\": \"co3\", \"label\": \"Proposition d’une alternative moins chère\", \"proof\": false, \"weight\": 1}]}, {\"key\": \"confidentialite\", \"label\": \"Confidentialité\", \"weight\": 2, \"criteria\": [{\"key\": \"cf1\", \"label\": \"Échange discret au comptoir\", \"proof\": false, \"weight\": 1}, {\"key\": \"cf2\", \"label\": \"Ordonnance non lisible par les autres clients\", \"proof\": false, \"weight\": 1}]}, {\"key\": \"proprete\", \"label\": \"Propreté\", \"weight\": 1, \"criteria\": [{\"key\": \"pr1\", \"label\": \"Comptoir et sol propres\", \"proof\": false, \"weight\": 1}, {\"key\": \"pr2\", \"label\": \"Rayons rangés\", \"proof\": false, \"weight\": 1}]}]',1,'2026-12-12 14:34:28','2026-12-12 14:34:28');
/*!40000 ALTER TABLE `mystery_grids` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `mystery_photos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `mystery_photos` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `visit_id` bigint unsigned NOT NULL,
  `criterion_key` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `original_name` varchar(190) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `mystery_photos_ulid_unique` (`ulid`),
  KEY `mystery_photos_visit_id_foreign` (`visit_id`),
  CONSTRAINT `mystery_photos_visit_id_foreign` FOREIGN KEY (`visit_id`) REFERENCES `mystery_visits` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `mystery_photos` WRITE;
/*!40000 ALTER TABLE `mystery_photos` DISABLE KEYS */;
/*!40000 ALTER TABLE `mystery_photos` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `mystery_visits`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `mystery_visits` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `grid_id` bigint unsigned NOT NULL,
  `site_name` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `site_address` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `organization_id` bigint unsigned DEFAULT NULL,
  `mission_id` bigint unsigned DEFAULT NULL,
  `visit_date` date NOT NULL,
  `evaluator_id` bigint unsigned DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'planned',
  `grid_snapshot` json NOT NULL,
  `answers` json DEFAULT NULL,
  `general_comment` text COLLATE utf8mb4_unicode_ci,
  `score_global` decimal(5,2) DEFAULT NULL,
  `section_scores` json DEFAULT NULL,
  `submitted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `mystery_visits_ulid_unique` (`ulid`),
  KEY `mystery_visits_grid_id_foreign` (`grid_id`),
  KEY `mystery_visits_evaluator_id_foreign` (`evaluator_id`),
  KEY `mystery_visits_organization_id_index` (`organization_id`),
  KEY `mystery_visits_mission_id_index` (`mission_id`),
  CONSTRAINT `mystery_visits_evaluator_id_foreign` FOREIGN KEY (`evaluator_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `mystery_visits_grid_id_foreign` FOREIGN KEY (`grid_id`) REFERENCES `mystery_grids` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `mystery_visits` WRITE;
/*!40000 ALTER TABLE `mystery_visits` DISABLE KEYS */;
INSERT INTO `mystery_visits` VALUES (1,'01M9NATG9AF54ZND6C4KZ3W6TG',1,'Pharmacie du Faso — Ouaga 2000','Avenue Kwame N’Krumah, Ouagadougou',NULL,NULL,'2026-11-28',2,'submitted','{\"name\": \"Pharmacies — parcours patient\", \"sections\": [{\"key\": \"accueil\", \"label\": \"Accueil\", \"weight\": 2, \"criteria\": [{\"key\": \"ac1\", \"label\": \"Salutation dans les 30 secondes\", \"proof\": false, \"weight\": 1}, {\"key\": \"ac2\", \"label\": \"Sourire et écoute\", \"proof\": false, \"weight\": 1}, {\"key\": \"ac3\", \"label\": \"Tenue du personnel\", \"proof\": false, \"weight\": 1}]}, {\"key\": \"attente\", \"label\": \"Temps d’attente\", \"weight\": 1, \"criteria\": [{\"key\": \"at1\", \"label\": \"Attente inférieure à 5 minutes\", \"proof\": false, \"weight\": 1}, {\"key\": \"at2\", \"label\": \"Information en cas d’attente longue\", \"proof\": false, \"weight\": 1}]}, {\"key\": \"conseil\", \"label\": \"Conseil\", \"weight\": 3, \"criteria\": [{\"key\": \"co1\", \"label\": \"Questions sur les symptômes et allergies\", \"proof\": false, \"weight\": 1}, {\"key\": \"co2\", \"label\": \"Posologie expliquée\", \"proof\": false, \"weight\": 1}, {\"key\": \"co3\", \"label\": \"Proposition d’une alternative moins chère\", \"proof\": false, \"weight\": 1}]}, {\"key\": \"confidentialite\", \"label\": \"Confidentialité\", \"weight\": 2, \"criteria\": [{\"key\": \"cf1\", \"label\": \"Échange discret au comptoir\", \"proof\": false, \"weight\": 1}, {\"key\": \"cf2\", \"label\": \"Ordonnance non lisible par les autres clients\", \"proof\": false, \"weight\": 1}]}, {\"key\": \"proprete\", \"label\": \"Propreté\", \"weight\": 1, \"criteria\": [{\"key\": \"pr1\", \"label\": \"Comptoir et sol propres\", \"proof\": false, \"weight\": 1}, {\"key\": \"pr2\", \"label\": \"Rayons rangés\", \"proof\": false, \"weight\": 1}]}]}','{\"ac1\": {\"note\": 4, \"comment\": null}, \"ac2\": {\"note\": 5, \"comment\": null}, \"ac3\": {\"note\": 5, \"comment\": null}, \"at1\": {\"note\": 3, \"comment\": \"À améliorer.\"}, \"at2\": {\"note\": 2, \"comment\": \"À améliorer.\"}, \"cf1\": {\"note\": 3, \"comment\": \"À améliorer.\"}, \"cf2\": {\"note\": 4, \"comment\": null}, \"co1\": {\"note\": 4, \"comment\": null}, \"co2\": {\"note\": 5, \"comment\": null}, \"co3\": {\"note\": 3, \"comment\": \"À améliorer.\"}, \"pr1\": {\"note\": 5, \"comment\": null}, \"pr2\": {\"note\": 4, \"comment\": null}}','Équipe aimable ; l’attente et la discrétion au comptoir sont à travailler.',78.52,'[{\"key\": \"accueil\", \"label\": \"Accueil\", \"score\": 93.33, \"weight\": 2}, {\"key\": \"attente\", \"label\": \"Temps d’attente\", \"score\": 50, \"weight\": 1}, {\"key\": \"conseil\", \"label\": \"Conseil\", \"score\": 80, \"weight\": 3}, {\"key\": \"confidentialite\", \"label\": \"Confidentialité\", \"score\": 70, \"weight\": 2}, {\"key\": \"proprete\", \"label\": \"Propreté\", \"score\": 90, \"weight\": 1}]','2026-11-28 14:34:29','2026-12-12 14:34:29','2026-12-12 14:34:29');
/*!40000 ALTER TABLE `mystery_visits` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `newsletter_subscribers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `newsletter_subscribers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `consented_at` timestamp NULL DEFAULT NULL,
  `confirmed_at` timestamp NULL DEFAULT NULL,
  `unsubscribed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `newsletter_subscribers_ulid_unique` (`ulid`),
  UNIQUE KEY `newsletter_subscribers_email_unique` (`email`),
  KEY `newsletter_subscribers_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `newsletter_subscribers` WRITE;
/*!40000 ALTER TABLE `newsletter_subscribers` DISABLE KEYS */;
/*!40000 ALTER TABLE `newsletter_subscribers` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `notifications` (
  `id` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `notifiable_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `notifiable_id` bigint unsigned NOT NULL,
  `data` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `notifications_notifiable_type_notifiable_id_index` (`notifiable_type`,`notifiable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `offer_discount_rules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `offer_discount_rules` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `scope` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `offer_sector_id` bigint unsigned DEFAULT NULL,
  `offer_formula_id` bigint unsigned DEFAULT NULL,
  `type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `threshold` int unsigned NOT NULL,
  `percent` tinyint unsigned NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `offer_discount_rules_ulid_unique` (`ulid`),
  KEY `offer_discount_rules_offer_sector_id_foreign` (`offer_sector_id`),
  KEY `offer_discount_rules_offer_formula_id_foreign` (`offer_formula_id`),
  KEY `offer_discount_rules_is_active_index` (`is_active`),
  CONSTRAINT `offer_discount_rules_offer_formula_id_foreign` FOREIGN KEY (`offer_formula_id`) REFERENCES `offer_formulas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `offer_discount_rules_offer_sector_id_foreign` FOREIGN KEY (`offer_sector_id`) REFERENCES `offer_sectors` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `offer_discount_rules` WRITE;
/*!40000 ALTER TABLE `offer_discount_rules` DISABLE KEYS */;
INSERT INTO `offer_discount_rules` VALUES (1,'01M9NATAY15BS8WPZMKNEDCD9N','Réseau de pharmacies : 10 % dès 3 établissements','sector',3,NULL,'volume',3,10,1,'2026-12-12 14:34:23','2026-12-12 14:34:23');
/*!40000 ALTER TABLE `offer_discount_rules` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `offer_formula_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `offer_formula_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `offer_formula_id` bigint unsigned NOT NULL,
  `offer_item_id` bigint unsigned NOT NULL,
  `kind` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'included',
  `option_price` bigint unsigned DEFAULT NULL,
  `quantity` smallint unsigned NOT NULL DEFAULT '1',
  `position` int unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `offer_formula_items_offer_formula_id_offer_item_id_unique` (`offer_formula_id`,`offer_item_id`),
  UNIQUE KEY `offer_formula_items_ulid_unique` (`ulid`),
  KEY `offer_formula_items_offer_item_id_foreign` (`offer_item_id`),
  CONSTRAINT `offer_formula_items_offer_formula_id_foreign` FOREIGN KEY (`offer_formula_id`) REFERENCES `offer_formulas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `offer_formula_items_offer_item_id_foreign` FOREIGN KEY (`offer_item_id`) REFERENCES `offer_items` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `offer_formula_items` WRITE;
/*!40000 ALTER TABLE `offer_formula_items` DISABLE KEYS */;
INSERT INTO `offer_formula_items` VALUES (1,'01M9NATAFKBSR1453Z0MJ8WG58',1,2,'included',NULL,1,0,'2026-12-12 14:34:23','2026-12-12 14:34:23'),(2,'01M9NATAFWYEBDJ6QBJ42XHNVH',1,8,'option',NULL,1,1,'2026-12-12 14:34:23','2026-12-12 14:34:23'),(3,'01M9NATAG5ZA90F4ZMYV3H86KE',1,6,'option',NULL,1,2,'2026-12-12 14:34:23','2026-12-12 14:34:23'),(4,'01M9NATAK3SDKNH682WS16PNTK',2,1,'included',NULL,1,0,'2026-12-12 14:34:23','2026-12-12 14:34:23'),(5,'01M9NATAKB3BJ6QG1VJJ7TCD61',2,2,'included',NULL,2,1,'2026-12-12 14:34:23','2026-12-12 14:34:23'),(6,'01M9NATAKJCSM4TWMWVZNFKGA8',2,8,'included',NULL,1,2,'2026-12-12 14:34:23','2026-12-12 14:34:23'),(7,'01M9NATAKS477Q18Q3GJRJ11F6',2,5,'option',280000,1,3,'2026-12-12 14:34:23','2026-12-12 14:34:23'),(8,'01M9NATAM0Q5D764333KGJNM57',2,9,'option',NULL,1,4,'2026-12-12 14:34:23','2026-12-12 14:34:23'),(9,'01M9NATAN9WDCJ0TA4CDS1Y00D',3,1,'included',NULL,1,0,'2026-12-12 14:34:23','2026-12-12 14:34:23'),(10,'01M9NATANF69WRJFFMQWEBGETD',3,2,'included',NULL,3,1,'2026-12-12 14:34:23','2026-12-12 14:34:23'),(11,'01M9NATANPJDFMMEYQ5C1VBWKP',3,8,'included',NULL,1,2,'2026-12-12 14:34:23','2026-12-12 14:34:23'),(12,'01M9NATANW3XN423PY57BASFRA',3,6,'included',NULL,2,3,'2026-12-12 14:34:23','2026-12-12 14:34:23'),(13,'01M9NATAP3TNRR8ETGDWWW971D',3,3,'included',NULL,1,4,'2026-12-12 14:34:23','2026-12-12 14:34:23'),(14,'01M9NATAP9D4XVVQ78GTD99XQD',3,4,'included',NULL,1,5,'2026-12-12 14:34:23','2026-12-12 14:34:23'),(15,'01M9NATAPHRBHCYPJ1KSKW3PFE',3,5,'included',NULL,1,6,'2026-12-12 14:34:23','2026-12-12 14:34:23'),(16,'01M9NATAPQBFXHCJ9GE1ZV1A7J',3,7,'option',400000,1,7,'2026-12-12 14:34:23','2026-12-12 14:34:23'),(17,'01M9NATAR3CGNBZEK7CN4KP7Z7',4,10,'included',NULL,1,0,'2026-12-12 14:34:23','2026-12-12 14:34:23'),(18,'01M9NATARBVZET084BH4WHW464',4,12,'option',NULL,1,1,'2026-12-12 14:34:23','2026-12-12 14:34:23'),(19,'01M9NATASP2ZQ0YVVFZTMHFTJ8',5,11,'included',NULL,1,0,'2026-12-12 14:34:23','2026-12-12 14:34:23'),(20,'01M9NATASYYP2X959XJ1S70H5G',5,10,'option',NULL,1,1,'2026-12-12 14:34:23','2026-12-12 14:34:23'),(21,'01M9NATAV8PH3KGE12ZP3B7BMM',6,12,'included',NULL,1,0,'2026-12-12 14:34:23','2026-12-12 14:34:23'),(22,'01M9NATAWGQMNPQBZAR7QW43EK',7,9,'included',NULL,1,0,'2026-12-12 14:34:23','2026-12-12 14:34:23');
/*!40000 ALTER TABLE `offer_formula_items` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `offer_formula_sector`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `offer_formula_sector` (
  `offer_formula_id` bigint unsigned NOT NULL,
  `offer_sector_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`offer_formula_id`,`offer_sector_id`),
  KEY `offer_formula_sector_offer_sector_id_foreign` (`offer_sector_id`),
  CONSTRAINT `offer_formula_sector_offer_formula_id_foreign` FOREIGN KEY (`offer_formula_id`) REFERENCES `offer_formulas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `offer_formula_sector_offer_sector_id_foreign` FOREIGN KEY (`offer_sector_id`) REFERENCES `offer_sectors` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `offer_formula_sector` WRITE;
/*!40000 ALTER TABLE `offer_formula_sector` DISABLE KEYS */;
INSERT INTO `offer_formula_sector` VALUES (4,1),(5,1),(6,1),(1,3),(2,3),(3,3),(7,5);
/*!40000 ALTER TABLE `offer_formula_sector` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `offer_formula_versions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `offer_formula_versions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `offer_formula_id` bigint unsigned NOT NULL,
  `version` int unsigned NOT NULL,
  `snapshot` json NOT NULL,
  `checksum` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `offer_formula_versions_offer_formula_id_version_unique` (`offer_formula_id`,`version`),
  UNIQUE KEY `offer_formula_versions_ulid_unique` (`ulid`),
  KEY `offer_formula_versions_created_by_foreign` (`created_by`),
  CONSTRAINT `offer_formula_versions_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `offer_formula_versions_offer_formula_id_foreign` FOREIGN KEY (`offer_formula_id`) REFERENCES `offer_formulas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `offer_formula_versions` WRITE;
/*!40000 ALTER TABLE `offer_formula_versions` DISABLE KEYS */;
INSERT INTO `offer_formula_versions` VALUES (1,'01M9NATAJDBHZC9C9CZYFJ6QQJ',1,1,'{\"items\": [{\"kind\": \"included\", \"slug\": \"excellence-accueil-relation-patient\", \"type\": \"training\", \"unit\": \"day\", \"title\": \"Excellence de l’accueil et relation patient\", \"position\": 0, \"quantity\": 1, \"item_ulid\": \"01M9NATA6YXDFYX35NWAJDJ1AF\", \"base_price\": 300000, \"option_price\": null}, {\"kind\": \"option\", \"slug\": \"charte-accueil-standards-service\", \"type\": \"workshop\", \"unit\": \"flat\", \"title\": \"Charte d’accueil et standards de service\", \"position\": 1, \"quantity\": 1, \"item_ulid\": \"01M9NATAAEEFKX7BA5B9W9NAXK\", \"base_price\": 200000, \"option_price\": null}, {\"kind\": \"option\", \"slug\": \"visite-mystere-patient-mystere\", \"type\": \"mystery_visit\", \"unit\": \"visit\", \"title\": \"Visite mystère « Patient mystère »\", \"position\": 2, \"quantity\": 1, \"item_ulid\": \"01M9NATA9D9H13WHFQD00DXKSZ\", \"base_price\": 150000, \"option_price\": null}], \"formula\": {\"name\": \"Découverte\", \"slug\": \"pharmacies-decouverte\", \"ulid\": \"01M9NATAEFVRZ8PXGNVRT93EPQ\", \"price\": 350000, \"status\": \"published\", \"audience\": \"Petite officine, premier résultat rapide.\", \"currency\": \"XOF\", \"duration\": \"1 à 2 semaines\", \"conditions\": \"Prix hors taxes pour une officine de 12 personnes au plus. Sessions inter-structures à prix réduit. Paiement 50 % à la commande, 50 % à la fin, par Orange Money ou virement. Frais de salle, de repas et de déplacement en sus.\", \"installments\": [\"full\", \"half\"], \"pricing_mode\": \"flat_options\", \"billable_days\": null, \"price_display\": \"from\", \"installments_note\": null}, \"sectors\": [\"pharmacies-sante\"]}','29c0f5e069b2e3ef29fd94d7c484c99907ffe02ed77fc449f2a458febd9126c3',NULL,'2026-12-12 14:34:23'),(2,'01M9NATAMMCW6J8SCPJSV7DMRM',2,1,'{\"items\": [{\"kind\": \"included\", \"slug\": \"diagnostic-pharmacie-360\", \"type\": \"diagnostic\", \"unit\": \"flat\", \"title\": \"Diagnostic Pharmacie 360°\", \"position\": 0, \"quantity\": 1, \"item_ulid\": \"01M9NATA6GXRKQX7XVHAD7HRE8\", \"base_price\": 250000, \"option_price\": null}, {\"kind\": \"included\", \"slug\": \"excellence-accueil-relation-patient\", \"type\": \"training\", \"unit\": \"day\", \"title\": \"Excellence de l’accueil et relation patient\", \"position\": 1, \"quantity\": 2, \"item_ulid\": \"01M9NATA6YXDFYX35NWAJDJ1AF\", \"base_price\": 300000, \"option_price\": null}, {\"kind\": \"included\", \"slug\": \"charte-accueil-standards-service\", \"type\": \"workshop\", \"unit\": \"flat\", \"title\": \"Charte d’accueil et standards de service\", \"position\": 2, \"quantity\": 1, \"item_ulid\": \"01M9NATAAEEFKX7BA5B9W9NAXK\", \"base_price\": 200000, \"option_price\": null}, {\"kind\": \"option\", \"slug\": \"pharmacie-protection-sociale-amu\", \"type\": \"training\", \"unit\": \"day\", \"title\": \"Pharmacie et protection sociale (AMU)\", \"position\": 3, \"quantity\": 1, \"item_ulid\": \"01M9NATA8S1JK26ZWZ27WETE3K\", \"base_price\": 300000, \"option_price\": 280000}, {\"kind\": \"option\", \"slug\": \"formation-en-ligne-accueil-patient\", \"type\": \"training\", \"unit\": \"participant\", \"title\": \"Formation en ligne sur l’accueil patient\", \"position\": 4, \"quantity\": 1, \"item_ulid\": \"01M9NATAB0QMMJKSGWJDKMX44K\", \"base_price\": 100000, \"option_price\": null}], \"formula\": {\"name\": \"Essentiel\", \"slug\": \"pharmacies-essentiel\", \"ulid\": \"01M9NATAJNHK8GWZ663DHZ9P5E\", \"price\": 1400000, \"status\": \"published\", \"audience\": \"Amélioration durable de l’accueil.\", \"currency\": \"XOF\", \"duration\": \"3 mois\", \"conditions\": \"Prix hors taxes pour une officine de 12 personnes au plus. Sessions inter-structures à prix réduit. Paiement 50 % à la commande, 50 % à la fin, par Orange Money ou virement. Frais de salle, de repas et de déplacement en sus.\", \"installments\": [\"full\", \"half\"], \"pricing_mode\": \"flat_options\", \"billable_days\": null, \"price_display\": \"from\", \"installments_note\": null}, \"sectors\": [\"pharmacies-sante\"]}','12ad0672aa4da060af50315b6120e866fd659e630ce12ad499d629e84330d524',NULL,'2026-12-12 14:34:23'),(3,'01M9NATAQCDEV7MBYX6F6144TR',3,1,'{\"items\": [{\"kind\": \"included\", \"slug\": \"diagnostic-pharmacie-360\", \"type\": \"diagnostic\", \"unit\": \"flat\", \"title\": \"Diagnostic Pharmacie 360°\", \"position\": 0, \"quantity\": 1, \"item_ulid\": \"01M9NATA6GXRKQX7XVHAD7HRE8\", \"base_price\": 250000, \"option_price\": null}, {\"kind\": \"included\", \"slug\": \"excellence-accueil-relation-patient\", \"type\": \"training\", \"unit\": \"day\", \"title\": \"Excellence de l’accueil et relation patient\", \"position\": 1, \"quantity\": 3, \"item_ulid\": \"01M9NATA6YXDFYX35NWAJDJ1AF\", \"base_price\": 300000, \"option_price\": null}, {\"kind\": \"included\", \"slug\": \"charte-accueil-standards-service\", \"type\": \"workshop\", \"unit\": \"flat\", \"title\": \"Charte d’accueil et standards de service\", \"position\": 2, \"quantity\": 1, \"item_ulid\": \"01M9NATAAEEFKX7BA5B9W9NAXK\", \"base_price\": 200000, \"option_price\": null}, {\"kind\": \"included\", \"slug\": \"visite-mystere-patient-mystere\", \"type\": \"mystery_visit\", \"unit\": \"visit\", \"title\": \"Visite mystère « Patient mystère »\", \"position\": 3, \"quantity\": 2, \"item_ulid\": \"01M9NATA9D9H13WHFQD00DXKSZ\", \"base_price\": 150000, \"option_price\": null}, {\"kind\": \"included\", \"slug\": \"team-building-cohesion\", \"type\": \"team_building\", \"unit\": \"day\", \"title\": \"Team building « Cohésion et esprit d’équipe »\", \"position\": 4, \"quantity\": 1, \"item_ulid\": \"01M9NATA7CPV0Q7205N2B6V4JM\", \"base_price\": 400000, \"option_price\": null}, {\"kind\": \"included\", \"slug\": \"coaching-individuel-professionnel\", \"type\": \"coaching\", \"unit\": \"cycle\", \"title\": \"Coaching individuel et professionnel\", \"position\": 5, \"quantity\": 1, \"item_ulid\": \"01M9NATA81JJ7XDD0XK6V2MA28\", \"base_price\": 180000, \"option_price\": null}, {\"kind\": \"included\", \"slug\": \"pharmacie-protection-sociale-amu\", \"type\": \"training\", \"unit\": \"day\", \"title\": \"Pharmacie et protection sociale (AMU)\", \"position\": 6, \"quantity\": 1, \"item_ulid\": \"01M9NATA8S1JK26ZWZ27WETE3K\", \"base_price\": 300000, \"option_price\": null}, {\"kind\": \"option\", \"slug\": \"programme-leadership-titulaire\", \"type\": \"programme\", \"unit\": \"participant\", \"title\": \"Programme Leadership du titulaire\", \"position\": 7, \"quantity\": 1, \"item_ulid\": \"01M9NATA9YE63561TF8Y2QT2CM\", \"base_price\": 450000, \"option_price\": 400000}], \"formula\": {\"name\": \"Excellence\", \"slug\": \"pharmacies-excellence\", \"ulid\": \"01M9NATAMWWZPZDAC5EYABT1ZR\", \"price\": 2500000, \"status\": \"published\", \"audience\": \"Grande officine, groupement ou réseau.\", \"currency\": \"XOF\", \"duration\": \"6 mois · paiement en 3 fois\", \"conditions\": \"Prix hors taxes pour une officine de 12 personnes au plus. Sessions inter-structures à prix réduit. Paiement 50 % à la commande, 50 % à la fin, par Orange Money ou virement. Frais de salle, de repas et de déplacement en sus.\", \"installments\": [\"three\", \"half\"], \"pricing_mode\": \"flat_options\", \"billable_days\": null, \"price_display\": \"from\", \"installments_note\": null}, \"sectors\": [\"pharmacies-sante\"]}','1f32f4380106d9a1176a7d0fabe1823a793b7ece2d82998aa647612842c15cc8',NULL,'2026-12-12 14:34:23'),(4,'01M9NATARZ87TXVS5GY3C1S75M',4,1,'{\"items\": [{\"kind\": \"included\", \"slug\": \"diagnostic-mutuelle\", \"type\": \"diagnostic\", \"unit\": \"flat\", \"title\": \"Diagnostic de la mutuelle\", \"position\": 0, \"quantity\": 1, \"item_ulid\": \"01M9NATABN55SZC3YJECWBFQ1P\", \"base_price\": null, \"option_price\": null}, {\"kind\": \"option\", \"slug\": \"formation-elus-agents\", \"type\": \"training\", \"unit\": \"session\", \"title\": \"Formation des élus et agents\", \"position\": 1, \"quantity\": 1, \"item_ulid\": \"01M9NATACSB5W9VWJGRCDPVA36\", \"base_price\": null, \"option_price\": null}], \"formula\": {\"name\": \"Diagnostic de la mutuelle\", \"slug\": \"mutuelles-diagnostic\", \"ulid\": \"01M9NATAQNY6PRQWYQZ08WY7R4\", \"price\": null, \"status\": \"published\", \"audience\": \"Faire le point sur l’organisation et les comptes.\", \"currency\": \"XOF\", \"duration\": \"Selon la taille de la mutuelle\", \"conditions\": \"Frais de salle, de repas et de déplacement en sus. Paiement par Orange Money ou virement.\", \"installments\": [\"half\"], \"pricing_mode\": \"quote\", \"billable_days\": null, \"price_display\": \"quote\", \"installments_note\": null}, \"sectors\": [\"mutuelles-sociales\"]}','24aaea34f50a872006ab4cc3f9571482f81ded4783b1cc1c9678ff37c4441ce9',NULL,'2026-12-12 14:34:23'),(5,'01M9NATATKC4FRCNZ76YHGRCGG',5,1,'{\"items\": [{\"kind\": \"included\", \"slug\": \"accompagnement-agrement\", \"type\": \"support\", \"unit\": \"flat\", \"title\": \"Accompagnement à l’agrément\", \"position\": 0, \"quantity\": 1, \"item_ulid\": \"01M9NATAC8WFV7BK9HTZX3R6MJ\", \"base_price\": null, \"option_price\": null}, {\"kind\": \"option\", \"slug\": \"diagnostic-mutuelle\", \"type\": \"diagnostic\", \"unit\": \"flat\", \"title\": \"Diagnostic de la mutuelle\", \"position\": 1, \"quantity\": 1, \"item_ulid\": \"01M9NATABN55SZC3YJECWBFQ1P\", \"base_price\": null, \"option_price\": null}], \"formula\": {\"name\": \"Accompagnement à l’agrément\", \"slug\": \"mutuelles-accompagnement-agrement\", \"ulid\": \"01M9NATAS8HFNGH967TNPMG54B\", \"price\": null, \"status\": \"published\", \"audience\": \"Pour les projets de mutuelle.\", \"currency\": \"XOF\", \"duration\": \"Jusqu’au dépôt du dossier\", \"conditions\": \"Frais de salle, de repas et de déplacement en sus. Paiement par Orange Money ou virement.\", \"installments\": [\"half\", \"three\"], \"pricing_mode\": \"quote\", \"billable_days\": null, \"price_display\": \"quote\", \"installments_note\": null}, \"sectors\": [\"mutuelles-sociales\"]}','e220c3d243a8ffeeb764a04df52234ab9fafb9a4929d81f507bea6ba2739df99',NULL,'2026-12-12 14:34:23'),(6,'01M9NATAVV3TY4J1RH8YFVS6JE',6,1,'{\"items\": [{\"kind\": \"included\", \"slug\": \"formation-elus-agents\", \"type\": \"training\", \"unit\": \"session\", \"title\": \"Formation des élus et agents\", \"position\": 0, \"quantity\": 1, \"item_ulid\": \"01M9NATACSB5W9VWJGRCDPVA36\", \"base_price\": null, \"option_price\": null}], \"formula\": {\"name\": \"Formation des élus et agents\", \"slug\": \"mutuelles-formation-elus-agents\", \"ulid\": \"01M9NATATT13X1WMR4NSMP7SW9\", \"price\": null, \"status\": \"published\", \"audience\": \"Pour une mutuelle en activité.\", \"currency\": \"XOF\", \"duration\": \"Sur mesure\", \"conditions\": \"Frais de salle, de repas et de déplacement en sus. Paiement par Orange Money ou virement.\", \"installments\": [\"full\"], \"pricing_mode\": \"quote\", \"billable_days\": null, \"price_display\": \"quote\", \"installments_note\": null}, \"sectors\": [\"mutuelles-sociales\"]}','f97ec98d14174cd3caf6729cc3834651d667c5620a6d6c0738dd46eb001db6ad',NULL,'2026-12-12 14:34:23'),(7,'01M9NATAX3Z38KHT28ENXYWYWE',7,1,'{\"items\": [{\"kind\": \"included\", \"slug\": \"formation-en-ligne-accueil-patient\", \"type\": \"training\", \"unit\": \"participant\", \"title\": \"Formation en ligne sur l’accueil patient\", \"position\": 0, \"quantity\": 1, \"item_ulid\": \"01M9NATAB0QMMJKSGWJDKMX44K\", \"base_price\": 100000, \"option_price\": null}], \"formula\": {\"name\": \"Accueil patient en ligne · inscription individuelle\", \"slug\": \"particuliers-accueil-patient-en-ligne\", \"ulid\": \"01M9NATAW39SXVPGDP0911QK71\", \"price\": 100000, \"status\": \"published\", \"audience\": \"Professionnels de santé qui se forment à titre personnel.\", \"currency\": \"XOF\", \"duration\": \"Séances en direct\", \"conditions\": \"Frais de salle, de repas et de déplacement en sus. Paiement par Orange Money ou virement.\", \"installments\": [\"full\"], \"pricing_mode\": \"per_participant\", \"billable_days\": null, \"price_display\": \"exact\", \"installments_note\": null}, \"sectors\": [\"particuliers\"]}','5dbce792b6f750eb00822bbf0075d49ed8cc39ac6547637654dfa4c5836b45e8',NULL,'2026-12-12 14:34:23');
/*!40000 ALTER TABLE `offer_formula_versions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `offer_formulas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `offer_formulas` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `audience` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `duration` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `badge` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `position` int unsigned NOT NULL DEFAULT '0',
  `pricing_mode` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'quote',
  `price` bigint unsigned DEFAULT NULL,
  `billable_days` smallint unsigned DEFAULT NULL,
  `currency` char(3) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'XOF',
  `price_display` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'quote',
  `show_details` tinyint(1) NOT NULL DEFAULT '1',
  `installments` json DEFAULT NULL,
  `installments_note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `conditions` text COLLATE utf8mb4_unicode_ci,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `is_featured` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `offer_formulas_ulid_unique` (`ulid`),
  UNIQUE KEY `offer_formulas_slug_unique` (`slug`),
  KEY `offer_formulas_position_index` (`position`),
  KEY `offer_formulas_status_index` (`status`),
  KEY `offer_formulas_is_featured_index` (`is_featured`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `offer_formulas` WRITE;
/*!40000 ALTER TABLE `offer_formulas` DISABLE KEYS */;
INSERT INTO `offer_formulas` VALUES (1,'01M9NATAEFVRZ8PXGNVRT93EPQ','Découverte','pharmacies-decouverte','Petite officine, premier résultat rapide.','1 à 2 semaines','Un premier pas concret : un regard extérieur sur l’accueil et une journée de formation de toute l’équipe.','1 à 2 semaines',0,'flat_options',350000,NULL,'XOF','from',1,'[\"full\", \"half\"]',NULL,'Prix hors taxes pour une officine de 12 personnes au plus. Sessions inter-structures à prix réduit. Paiement 50 % à la commande, 50 % à la fin, par Orange Money ou virement. Frais de salle, de repas et de déplacement en sus.','published',0,'2026-12-12 14:34:23','2026-12-12 14:34:23',NULL),(2,'01M9NATAJNHK8GWZ663DHZ9P5E','Essentiel','pharmacies-essentiel','Amélioration durable de l’accueil.','3 mois','Diagnostic complet, formation de l’équipe à l’accueil et charte de service, avec un suivi à 3 mois.','3 mois',1,'flat_options',1400000,NULL,'XOF','from',1,'[\"full\", \"half\"]',NULL,'Prix hors taxes pour une officine de 12 personnes au plus. Sessions inter-structures à prix réduit. Paiement 50 % à la commande, 50 % à la fin, par Orange Money ou virement. Frais de salle, de repas et de déplacement en sus.','published',1,'2026-12-12 14:34:23','2026-12-12 14:34:23',NULL),(3,'01M9NATAMWWZPZDAC5EYABT1ZR','Excellence','pharmacies-excellence','Grande officine, groupement ou réseau.','6 mois · paiement en 3 fois','Tout Essentiel, plus les visites mystère, le team building, le coaching et le volet protection sociale, avec un suivi à 6 mois.','La plus complète',2,'flat_options',2500000,NULL,'XOF','from',1,'[\"three\", \"half\"]',NULL,'Prix hors taxes pour une officine de 12 personnes au plus. Sessions inter-structures à prix réduit. Paiement 50 % à la commande, 50 % à la fin, par Orange Money ou virement. Frais de salle, de repas et de déplacement en sus.','published',1,'2026-12-12 14:34:23','2026-12-12 14:34:23',NULL),(4,'01M9NATAQNY6PRQWYQZ08WY7R4','Diagnostic de la mutuelle','mutuelles-diagnostic','Faire le point sur l’organisation et les comptes.','Selon la taille de la mutuelle',NULL,'Diagnostic',3,'quote',NULL,NULL,'XOF','quote',1,'[\"half\"]',NULL,'Frais de salle, de repas et de déplacement en sus. Paiement par Orange Money ou virement.','published',1,'2026-12-12 14:34:23','2026-12-12 14:34:23',NULL),(5,'01M9NATAS8HFNGH967TNPMG54B','Accompagnement à l’agrément','mutuelles-accompagnement-agrement','Pour les projets de mutuelle.','Jusqu’au dépôt du dossier',NULL,'Agrément',4,'quote',NULL,NULL,'XOF','quote',1,'[\"half\", \"three\"]',NULL,'Frais de salle, de repas et de déplacement en sus. Paiement par Orange Money ou virement.','published',0,'2026-12-12 14:34:23','2026-12-12 14:34:23',NULL),(6,'01M9NATATT13X1WMR4NSMP7SW9','Formation des élus et agents','mutuelles-formation-elus-agents','Pour une mutuelle en activité.','Sur mesure',NULL,'Équipe',5,'quote',NULL,NULL,'XOF','quote',1,'[\"full\"]',NULL,'Frais de salle, de repas et de déplacement en sus. Paiement par Orange Money ou virement.','published',0,'2026-12-12 14:34:23','2026-12-12 14:34:23',NULL),(7,'01M9NATAW39SXVPGDP0911QK71','Accueil patient en ligne · inscription individuelle','particuliers-accueil-patient-en-ligne','Professionnels de santé qui se forment à titre personnel.','Séances en direct',NULL,'En ligne',6,'per_participant',100000,NULL,'XOF','exact',1,'[\"full\"]',NULL,'Frais de salle, de repas et de déplacement en sus. Paiement par Orange Money ou virement.','published',0,'2026-12-12 14:34:23','2026-12-12 14:34:23',NULL);
/*!40000 ALTER TABLE `offer_formulas` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `offer_item_sector`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `offer_item_sector` (
  `offer_item_id` bigint unsigned NOT NULL,
  `offer_sector_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`offer_item_id`,`offer_sector_id`),
  KEY `offer_item_sector_offer_sector_id_foreign` (`offer_sector_id`),
  CONSTRAINT `offer_item_sector_offer_item_id_foreign` FOREIGN KEY (`offer_item_id`) REFERENCES `offer_items` (`id`) ON DELETE CASCADE,
  CONSTRAINT `offer_item_sector_offer_sector_id_foreign` FOREIGN KEY (`offer_sector_id`) REFERENCES `offer_sectors` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `offer_item_sector` WRITE;
/*!40000 ALTER TABLE `offer_item_sector` DISABLE KEYS */;
INSERT INTO `offer_item_sector` VALUES (10,1),(11,1),(12,1),(5,2),(13,2),(1,3),(2,3),(3,3),(4,3),(5,3),(6,3),(7,3),(8,3),(9,3),(3,4),(4,4),(4,5),(9,5);
/*!40000 ALTER TABLE `offer_item_sector` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `offer_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `offer_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `summary` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `objective` text COLLATE utf8mb4_unicode_ci,
  `contents` json DEFAULT NULL,
  `steps` json DEFAULT NULL,
  `format` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `deliverable` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `audience` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `unit` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'flat',
  `unit_quantity` smallint unsigned NOT NULL DEFAULT '1',
  `base_price` bigint unsigned DEFAULT NULL,
  `currency` char(3) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'XOF',
  `price_display` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'from',
  `faq` json DEFAULT NULL,
  `is_featured` tinyint(1) NOT NULL DEFAULT '0',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `position` int unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `offer_items_ulid_unique` (`ulid`),
  UNIQUE KEY `offer_items_slug_unique` (`slug`),
  KEY `offer_items_type_index` (`type`),
  KEY `offer_items_is_featured_index` (`is_featured`),
  KEY `offer_items_status_index` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `offer_items` WRITE;
/*!40000 ALTER TABLE `offer_items` DISABLE KEYS */;
INSERT INTO `offer_items` VALUES (1,'01M9NATA6GXRKQX7XVHAD7HRE8','diagnostic','Diagnostic Pharmacie 360°','diagnostic-pharmacie-360','Un état des lieux pour identifier les forces, les difficultés et les axes d’amélioration de votre pharmacie.',NULL,'Identifier les forces, les difficultés et les axes d’amélioration de l’officine, puis bâtir un plan d’amélioration réaliste.','[\"Qualité de l’accueil et de la relation patient\", \"Communication entre les collaborateurs\", \"Esprit d’équipe et cohésion\", \"Situations difficiles et réclamations\", \"Motivation et engagement du personnel\", \"Qualité du management et du leadership\"]','[{\"text\": \"Au comptoir, aux heures normales et de forte affluence.\", \"title\": \"Observation\"}, {\"text\": \"Avec le titulaire et chaque collaborateur, en toute confidentialité.\", \"title\": \"Entretiens\"}, {\"text\": \"Remplis sur téléphone par l’équipe, résultats à partir de 5 réponses.\", \"title\": \"Questionnaires anonymes\"}, {\"text\": \"Rapport, recommandations et plan d’amélioration remis dans votre espace.\", \"title\": \"Restitution\"}]','3 à 5 jours : observation, entretiens, questionnaires','Rapport, recommandations, plan d’amélioration','Toute l’équipe','flat',1,250000,'XOF','from','[{\"answer\": \"Non. L’observation est discrète et les entretiens sont planifiés en dehors des heures de forte affluence.\", \"question\": \"Le diagnostic perturbe-t-il le service ?\"}, {\"answer\": \"Oui. Les questionnaires sont anonymes et les résultats ne sont présentés qu’à partir de 5 réponses.\", \"question\": \"Les réponses de l’équipe sont-elles anonymes ?\"}]',1,'published',0,'2026-12-12 14:34:22','2026-12-12 14:34:22',NULL),(2,'01M9NATA6YXDFYX35NWAJDJ1AF','training','Excellence de l’accueil et relation patient','excellence-accueil-relation-patient','Une équipe orientée patient : accueil, écoute, gestion de l’attente et des situations délicates au comptoir.',NULL,'Installer des pratiques d’accueil homogènes et chaleureuses dans toute l’équipe.','[\"Les premières secondes de l’accueil\", \"Écoute active et reformulation\", \"Gestion de l’attente et de l’affluence\", \"Patients mécontents et réclamations\"]',NULL,'2 à 4 jours, ou modules de 3 h','Équipe orientée patient ; attestation','Assistants, préparateurs, caissiers, personnel d’accueil','day',1,300000,'XOF','from',NULL,1,'published',1,'2026-12-12 14:34:22','2026-12-12 14:34:22',NULL),(3,'01M9NATA7CPV0Q7205N2B6V4JM','team_building','Team building « Cohésion et esprit d’équipe »','team-building-cohesion','Renforcer les liens pour une équipe soudée et solidaire.',NULL,'Améliorer la collaboration et réduire les tensions au sein de l’équipe.','[\"Jeux coopératifs et mises en situation\", \"Communication et confiance\", \"Engagements collectifs\"]',NULL,'1 journée ou 2 demi-journées','Meilleure collaboration','Toute l’équipe','day',1,400000,'XOF','from',NULL,0,'published',2,'2026-12-12 14:34:22','2026-12-12 14:34:22',NULL),(4,'01M9NATA81JJ7XDD0XK6V2MA28','coaching','Coaching individuel et professionnel','coaching-individuel-professionnel','Révéler le potentiel de chaque collaborateur et responsable.',NULL,'Accompagner une personne vers ses objectifs professionnels avec un plan de développement.','[\"Clarification des objectifs\", \"Forces et axes de progrès\", \"Plan d’action et suivi\"]',NULL,'6 séances d’1 h','Plan de développement','Titulaires, responsables, collaborateurs','cycle',1,180000,'XOF','from',NULL,1,'published',3,'2026-12-12 14:34:22','2026-12-12 14:34:22',NULL),(5,'01M9NATA8S1JK26ZWZ27WETE3K','training','Pharmacie et protection sociale (AMU)','pharmacie-protection-sociale-amu','Bien accueillir les assurés et sécuriser le tiers payant.',NULL,'Maîtriser les règles de l’assurance maladie universelle et du tiers payant au comptoir.','[\"L’AMU et ses bénéficiaires\", \"Contrôle des droits et pièces justificatives\", \"Tiers payant : erreurs fréquentes et rejets\"]',NULL,'1 à 2 jours','Fiche réflexe du comptoir','Titulaires, assistants, caissiers','day',1,300000,'XOF','from',NULL,0,'published',4,'2026-12-12 14:34:22','2026-12-12 14:34:22',NULL),(6,'01M9NATA9D9H13WHFQD00DXKSZ','mystery_visit','Visite mystère « Patient mystère »','visite-mystere-patient-mystere','L’accueil tel que les patients le vivent, mesuré avant et après.',NULL,'Mesurer objectivement la qualité de l’accueil avant et après l’accompagnement.','[\"Grille d’observation standardisée\", \"Visites avant et après\", \"Score d’accueil et comparaison\"]',NULL,'3 à 5 visites, avant et après','Score d’accueil','Officine','visit',3,150000,'XOF','from',NULL,0,'published',5,'2026-12-12 14:34:22','2026-12-12 14:34:22',NULL),(7,'01M9NATA9YE63561TF8Y2QT2CM','programme','Programme Leadership du titulaire','programme-leadership-titulaire','Ateliers et coaching pour piloter l’équipe et l’officine avec méthode.',NULL,'Doter le titulaire d’un plan de management et de pratiques de leadership.','[\"Rôle et posture du titulaire\", \"Déléguer et suivre\", \"Conduire les entretiens\", \"Plan de management\"]',NULL,'4 ateliers de 3 h + 2 coachings','Plan de management','Titulaires','participant',1,450000,'XOF','from',NULL,0,'published',6,'2026-12-12 14:34:22','2026-12-12 14:34:22',NULL),(8,'01M9NATAAEEFKX7BA5B9W9NAXK','workshop','Charte d’accueil et standards de service','charte-accueil-standards-service','Co-construire avec l’équipe les engagements d’accueil de l’officine.',NULL,'Formaliser des standards de service partagés et signés par toute l’équipe.','[\"Atelier de co-construction\", \"Rédaction des standards\", \"Signature et affichage\"]',NULL,'2 ateliers de 3 h','Charte signée','Toute l’équipe','flat',1,200000,'XOF','from',NULL,0,'published',7,'2026-12-12 14:34:22','2026-12-12 14:34:22',NULL),(9,'01M9NATAB0QMMJKSGWJDKMX44K','training','Formation en ligne sur l’accueil patient','formation-en-ligne-accueil-patient','Séances en direct pour se former à l’accueil patient sans quitter l’officine.',NULL,'Acquérir les fondamentaux de l’accueil patient et obtenir un certificat.','[\"Accueil et posture\", \"Communication avec le patient\", \"Cas pratiques au comptoir\"]',NULL,'Séances en direct','Certificat','Tout collaborateur d’officine','participant',1,100000,'XOF','exact',NULL,0,'published',8,'2026-12-12 14:34:22','2026-12-12 14:34:22',NULL),(10,'01M9NATABN55SZC3YJECWBFQ1P','diagnostic','Diagnostic de la mutuelle','diagnostic-mutuelle','Faire le point sur l’organisation, la gouvernance et les comptes de la mutuelle.',NULL,'Établir un état des lieux de la mutuelle et un plan d’amélioration priorisé.','[\"Revue de la gouvernance\", \"Revue comptable selon le PCMS\", \"Plan d’amélioration\"]',NULL,'Sur site et à distance','Rapport de diagnostic et plan d’amélioration','Élus et gérants de mutuelle','flat',1,NULL,'XOF','quote',NULL,1,'published',9,'2026-12-12 14:34:22','2026-12-12 14:34:22',NULL),(11,'01M9NATAC8WFV7BK9HTZX3R6MJ','support','Accompagnement à l’agrément','accompagnement-agrement','Appui aux projets de mutuelle jusqu’au dépôt d’un dossier d’agrément complet, conforme au règlement n°07/2009/CM/UEMOA.',NULL,'Déposer un dossier d’agrément complet et conforme.','[\"Étude de faisabilité et cotisation d’équilibre\", \"Statuts et règlement intérieur\", \"Revue du dossier d’agrément\", \"Suivi jusqu’au dépôt\"]',NULL,'Sur mesure','Dossier d’agrément complet','Porteurs de projets de mutuelle','flat',1,NULL,'XOF','quote',NULL,0,'published',10,'2026-12-12 14:34:22','2026-12-12 14:34:22',NULL),(12,'01M9NATACSB5W9VWJGRCDPVA36','training','Formation des élus et agents','formation-elus-agents','Modules au choix pour les élus et les agents d’une mutuelle en activité, en ligne ou sur site.',NULL,'Renforcer les compétences de gouvernance et de gestion des élus et des agents.','[\"Rôles et responsabilités des élus\", \"Gestion des adhérents et des cotisations\", \"Comptabilité PCMS pour non-comptables\"]',NULL,'En ligne ou sur site','Attestations','Élus, gérants, agents','session',1,NULL,'XOF','quote',NULL,0,'published',11,'2026-12-12 14:34:23','2026-12-12 14:34:23',NULL),(13,'01M9NATAD9TYDQ9QKZ395Y7WD0','support','Appui à la cartographie et aux priorités','appui-cartographie-priorites','Cartographier le système de protection sociale d’un pays et en dégager les priorités.',NULL,'Disposer d’une cartographie partagée du système et d’une liste de priorités argumentée.','[\"Revue documentaire\", \"Ateliers avec les parties prenantes\", \"Cartographie et priorités\"]',NULL,'Ateliers et revue documentaire','Cartographie du système','Ministères, caisses, ONG, partenaires','flat',1,NULL,'XOF','quote',NULL,0,'published',12,'2026-12-12 14:34:23','2026-12-12 14:34:23',NULL);
/*!40000 ALTER TABLE `offer_items` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `offer_sectors`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `offer_sectors` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `icon` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `position` int unsigned NOT NULL DEFAULT '0',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `seo_title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `seo_description` varchar(320) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `offer_sectors_ulid_unique` (`ulid`),
  UNIQUE KEY `offer_sectors_slug_unique` (`slug`),
  KEY `offer_sectors_position_index` (`position`),
  KEY `offer_sectors_status_index` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `offer_sectors` WRITE;
/*!40000 ALTER TABLE `offer_sectors` DISABLE KEYS */;
INSERT INTO `offer_sectors` VALUES (1,'01M9NATA4EBPYJYFQ2C9ZM2ZVW','Mutuelles sociales et unions','mutuelles-sociales','Élus, gérants, gestionnaires, comptables et porteurs de projets de mutuelle : création, agrément, gouvernance, comptabilité PCMS, formation des élus et des agents.','users',NULL,0,'published','Mutuelles sociales et unions · PRIME RISE ACADEMY','Élus, gérants, gestionnaires, comptables et porteurs de projets de mutuelle : création, agrément, gouvernance, comptabilité PCMS, formation des élus et des agents.','2026-12-12 14:34:22','2026-12-12 14:34:22',NULL),(2,'01M9NATA4MT7T2RA8GRZB2WHRS','Protection sociale et CSU','protection-sociale-csu','Ministères, caisses de sécurité sociale, organismes de gestion de l’AMU, ONG, partenaires techniques et financiers, étudiants : formations intra, appui à la cartographie du système et à ses priorités.','shield',NULL,1,'published','Protection sociale et CSU · PRIME RISE ACADEMY','Ministères, caisses de sécurité sociale, organismes de gestion de l’AMU, ONG, partenaires techniques et financiers, étudiants : formations intra, appui à la cartographie du système et à ses priorités.','2026-12-12 14:34:22','2026-12-12 14:34:22',NULL),(3,'01M9NATA4VBEMQ09GANZT46K3S','Pharmacies et structures de santé','pharmacies-sante','Titulaires, assistants, préparateurs, caissiers et personnel d’accueil : diagnostic 360°, accueil et relation patient, AMU et tiers payant, visites mystère, charte d’accueil.','heart-pulse',NULL,2,'published','Pharmacies et structures de santé · PRIME RISE ACADEMY','Titulaires, assistants, préparateurs, caissiers et personnel d’accueil : diagnostic 360°, accueil et relation patient, AMU et tiers payant, visites mystère, charte d’accueil.','2026-12-12 14:34:22','2026-12-12 14:34:22',NULL),(4,'01M9NATA52NVXY311KK63Z45KT','Entreprises et organisations','entreprises-organisations','Directions, RH, managers et équipes : relations humaines, cohésion d’équipe, team building, coaching et leadership.','briefcase',NULL,3,'published','Entreprises et organisations · PRIME RISE ACADEMY','Directions, RH, managers et équipes : relations humaines, cohésion d’équipe, team building, coaching et leadership.','2026-12-12 14:34:22','2026-12-12 14:34:22',NULL),(5,'01M9NATA591GDCJYYHKPW6CTKZ','Particuliers','particuliers','Professionnels en reconversion ou en montée en compétence : achat individuel de certificats et de modules en autonomie.','user',NULL,4,'published','Particuliers · PRIME RISE ACADEMY','Professionnels en reconversion ou en montée en compétence : achat individuel de certificats et de modules en autonomie.','2026-12-12 14:34:22','2026-12-12 14:34:22',NULL);
/*!40000 ALTER TABLE `offer_sectors` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `onsite_participants`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `onsite_participants` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `session_id` bigint unsigned NOT NULL,
  `name` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(190) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `signed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `onsite_participants_ulid_unique` (`ulid`),
  UNIQUE KEY `onsite_participants_session_id_email_unique` (`session_id`,`email`),
  CONSTRAINT `onsite_participants_session_id_foreign` FOREIGN KEY (`session_id`) REFERENCES `onsite_sessions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `onsite_participants` WRITE;
/*!40000 ALTER TABLE `onsite_participants` DISABLE KEYS */;
/*!40000 ALTER TABLE `onsite_participants` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `onsite_sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `onsite_sessions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kind` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'training',
  `location` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `starts_at` datetime NOT NULL,
  `ends_at` datetime DEFAULT NULL,
  `capacity` smallint unsigned NOT NULL DEFAULT '20',
  `facilitator` varchar(160) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `agenda` text COLLATE utf8mb4_unicode_ci,
  `organization_id` bigint unsigned DEFAULT NULL,
  `mission_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `onsite_sessions_ulid_unique` (`ulid`),
  KEY `onsite_sessions_organization_id_index` (`organization_id`),
  KEY `onsite_sessions_mission_id_index` (`mission_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `onsite_sessions` WRITE;
/*!40000 ALTER TABLE `onsite_sessions` DISABLE KEYS */;
INSERT INTO `onsite_sessions` VALUES (1,'01M9NATGP7428H6WH0F0X7283A','Atelier accueil et conseil au comptoir','team_building','Ouagadougou, salle partenaire','2026-12-26 09:00:00','2026-12-26 16:00:00',20,'Aissata Aisha BELEM épouse SOULAMA','09h00 Accueil et brise-glace\n10h00 Jeux de rôle au comptoir\n13h00 Déjeuner\n14h00 Défi d’équipe et engagements',NULL,NULL,'2026-12-12 14:34:29','2026-12-12 14:34:29');
/*!40000 ALTER TABLE `onsite_sessions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `order_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `order_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint unsigned NOT NULL,
  `purchasable_type` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `purchasable_ulid` varchar(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `source` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `unit_price` bigint unsigned NOT NULL,
  `quantity` int unsigned NOT NULL,
  `subtotal_amount` bigint unsigned NOT NULL,
  `discount_amount` bigint unsigned NOT NULL DEFAULT '0',
  `total_amount` bigint unsigned NOT NULL,
  `access_revoked_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `order_items_order_id_foreign` (`order_id`),
  KEY `order_items_purchasable_type_purchasable_ulid_index` (`purchasable_type`,`purchasable_ulid`),
  KEY `order_items_purchasable_type_index` (`purchasable_type`),
  CONSTRAINT `order_items_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `order_items` WRITE;
/*!40000 ALTER TABLE `order_items` DISABLE KEYS */;
INSERT INTO `order_items` VALUES (1,1,'course','01M9TP1F41BW5BX548NP21AQ33',NULL,'test',10000,1,10000,0,10000,NULL,'2026-12-15 16:21:26','2026-12-15 16:21:26');
/*!40000 ALTER TABLE `order_items` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `orders` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `reference` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_id` bigint unsigned NOT NULL,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payment_plan` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'full',
  `payment_method` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `currency` char(3) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'XOF',
  `subtotal_amount` bigint unsigned NOT NULL,
  `discount_amount` bigint unsigned NOT NULL DEFAULT '0',
  `tax_rate_bp` int unsigned NOT NULL DEFAULT '0',
  `tax_amount` bigint unsigned NOT NULL DEFAULT '0',
  `total_amount` bigint unsigned NOT NULL,
  `paid_amount` bigint unsigned NOT NULL DEFAULT '0',
  `refunded_amount` bigint unsigned NOT NULL DEFAULT '0',
  `coupon_id` bigint unsigned DEFAULT NULL,
  `coupon_code` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `billing` json NOT NULL,
  `terms_accepted_at` timestamp NULL DEFAULT NULL,
  `paid_at` timestamp NULL DEFAULT NULL,
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `orders_ulid_unique` (`ulid`),
  UNIQUE KEY `orders_reference_unique` (`reference`),
  KEY `orders_coupon_id_foreign` (`coupon_id`),
  KEY `orders_user_id_created_at_index` (`user_id`,`created_at`),
  KEY `orders_status_index` (`status`),
  CONSTRAINT `orders_coupon_id_foreign` FOREIGN KEY (`coupon_id`) REFERENCES `coupons` (`id`) ON DELETE SET NULL,
  CONSTRAINT `orders_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `orders` WRITE;
/*!40000 ALTER TABLE `orders` DISABLE KEYS */;
INSERT INTO `orders` VALUES (1,'01M9X84GKPCPXPPHD750BMXX5B','CMD-2026-000001',4,'paid','full','orange_money','XOF',10000,0,0,0,10000,10000,0,NULL,NULL,'{\"ifu\": null, \"city\": \"Ouagadougou\", \"name\": \"Awa Ouédraogo\", \"address\": \"ouaga 2000 , non loin de la mosquée de Kanazoé en partant vers le lycée Universalis après la station Petrofa à gauche\", \"country\": \"BF\", \"organization\": null}','2026-12-15 16:21:26','2026-12-15 16:21:36',NULL,'2026-12-15 16:21:26','2026-12-15 16:21:36');
/*!40000 ALTER TABLE `orders` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `organization_members`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `organization_members` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `organization_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `name` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `role` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'member',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'invited',
  `invited_at` datetime DEFAULT NULL,
  `joined_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `organization_members_organization_id_email_unique` (`organization_id`,`email`),
  UNIQUE KEY `organization_members_ulid_unique` (`ulid`),
  KEY `organization_members_user_id_foreign` (`user_id`),
  KEY `organization_members_status_index` (`status`),
  CONSTRAINT `organization_members_organization_id_foreign` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `organization_members_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `organization_members` WRITE;
/*!40000 ALTER TABLE `organization_members` DISABLE KEYS */;
INSERT INTO `organization_members` VALUES (1,'01M9NATHFNQG9S8ZDW6NWSR9JP',1,5,'Salimata Ouédraogo','salimata.ouedraogo@wend-panga.test','+226 70 00 00 01','member','active','2026-12-04 14:34:30','2026-12-06 14:34:30','2026-12-12 14:34:30','2026-12-12 14:34:30'),(2,'01M9NATJ7HXB679WSF2KP370HY',1,6,'Boukary Sawadogo','boukary.sawadogo@wend-panga.test','+226 70 00 00 02','member','active','2026-12-04 14:34:31','2026-12-06 14:34:31','2026-12-12 14:34:31','2026-12-12 14:34:31'),(3,'01M9NATJ7P962DP1M6JG5GNH1K',1,NULL,'Fatoumata Compaoré','fatoumata.compaore@wend-panga.test','+226 70 00 00 03','member','invited','2026-12-04 14:34:31',NULL,'2026-12-12 14:34:31','2026-12-12 14:34:31'),(4,'01M9NATJ7VJ8K56TGDEBKPKBRE',1,NULL,'Idrissa Nikiéma','idrissa.nikiema@wend-panga.test','+226 70 00 00 04','member','invited','2026-12-04 14:34:31',NULL,'2026-12-12 14:34:31','2026-12-12 14:34:31'),(5,'01M9NATJ7ZARDDC45060CZKQMB',1,NULL,'Rasmata Kaboré','rasmata.kabore@wend-panga.test','+226 70 00 00 05','member','invited','2026-12-04 14:34:31',NULL,'2026-12-12 14:34:31','2026-12-12 14:34:31');
/*!40000 ALTER TABLE `organization_members` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `organization_seat_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `organization_seat_requests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `organization_id` bigint unsigned NOT NULL,
  `type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject_ulid` varchar(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `quantity` smallint unsigned NOT NULL,
  `member_ids` json NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `organization_seat_requests_ulid_unique` (`ulid`),
  KEY `organization_seat_requests_organization_id_foreign` (`organization_id`),
  KEY `organization_seat_requests_status_index` (`status`),
  CONSTRAINT `organization_seat_requests_organization_id_foreign` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `organization_seat_requests` WRITE;
/*!40000 ALTER TABLE `organization_seat_requests` DISABLE KEYS */;
/*!40000 ALTER TABLE `organization_seat_requests` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `organization_seats`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `organization_seats` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `organization_id` bigint unsigned NOT NULL,
  `type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject_ulid` varchar(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `order_item_id` bigint unsigned DEFAULT NULL COMMENT 'Ligne de commande du module Commerce (sans clé étrangère)',
  `position` smallint unsigned NOT NULL DEFAULT '1',
  `user_id` bigint unsigned DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'available',
  `assigned_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `organization_seats_ulid_unique` (`ulid`),
  UNIQUE KEY `organization_seats_order_item_id_position_unique` (`order_item_id`,`position`),
  KEY `organization_seats_organization_id_foreign` (`organization_id`),
  KEY `organization_seats_user_id_foreign` (`user_id`),
  KEY `organization_seats_status_index` (`status`),
  CONSTRAINT `organization_seats_organization_id_foreign` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `organization_seats_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `organization_seats` WRITE;
/*!40000 ALTER TABLE `organization_seats` DISABLE KEYS */;
/*!40000 ALTER TABLE `organization_seats` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `organizations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `organizations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner_user_id` bigint unsigned NOT NULL,
  `name` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sector` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `city` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(190) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `organizations_owner_user_id_unique` (`owner_user_id`),
  UNIQUE KEY `organizations_ulid_unique` (`ulid`),
  CONSTRAINT `organizations_owner_user_id_foreign` FOREIGN KEY (`owner_user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `organizations` WRITE;
/*!40000 ALTER TABLE `organizations` DISABLE KEYS */;
INSERT INTO `organizations` VALUES (1,'01M9NATGQN0SDQ2KB8C42Y08KF',3,'Mutuelle Wend-Panga','Protection sociale','Ouagadougou','+226 70 11 22 33','contact@wend-panga.example','2026-12-12 14:34:29','2026-12-12 14:34:29');
/*!40000 ALTER TABLE `organizations` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `passkeys`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `passkeys` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `credential_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `credential` json NOT NULL,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `passkeys_credential_id_unique` (`credential_id`),
  KEY `passkeys_user_id_index` (`user_id`),
  CONSTRAINT `passkeys_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `passkeys` WRITE;
/*!40000 ALTER TABLE `passkeys` DISABLE KEYS */;
/*!40000 ALTER TABLE `passkeys` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `payment_events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `payment_events` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `driver` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `event_id` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `payment_id` bigint unsigned DEFAULT NULL,
  `reference` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `outcome` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `message` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `signature_valid` tinyint(1) NOT NULL DEFAULT '0',
  `payload` json DEFAULT NULL,
  `ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `payment_events_driver_event_id_unique` (`driver`,`event_id`),
  KEY `payment_events_payment_id_foreign` (`payment_id`),
  KEY `payment_events_outcome_index` (`outcome`),
  CONSTRAINT `payment_events_payment_id_foreign` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `payment_events` WRITE;
/*!40000 ALTER TABLE `payment_events` DISABLE KEYS */;
INSERT INTO `payment_events` VALUES (1,'simulated_mobile_money','evt_01M9X84SYV9G0M44895B6DW17M',1,'PAY-PITGUASH6WIHPJL5','processed','Paiement confirmé.',1,'{\"type\": \"payment.succeeded\", \"phone\": \"+226 75672644\", \"amount\": 10000, \"reason\": null, \"currency\": \"XOF\", \"event_id\": \"evt_01M9X84SYV9G0M44895B6DW17M\", \"operator\": \"orange_money\", \"reference\": \"PAY-PITGUASH6WIHPJL5\", \"timestamp\": 1797351696, \"transaction_id\": \"SIM-5BDZPMEA9PX2\"}','127.0.0.1','2026-12-15 16:21:36');
/*!40000 ALTER TABLE `payment_events` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `payments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `reference` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `order_id` bigint unsigned NOT NULL,
  `installment_id` bigint unsigned DEFAULT NULL,
  `user_id` bigint unsigned NOT NULL,
  `driver` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `method` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `provider_reference` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `amount` bigint unsigned NOT NULL,
  `currency` char(3) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'XOF',
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `failure_reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `proof_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `proof_original_name` varchar(190) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `proof_mime` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `proof_size` int unsigned DEFAULT NULL,
  `proof_submitted_at` timestamp NULL DEFAULT NULL,
  `reviewed_by` bigint unsigned DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `review_note` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `receipt_number` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `meta` json DEFAULT NULL,
  `confirmed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `payments_ulid_unique` (`ulid`),
  UNIQUE KEY `payments_reference_unique` (`reference`),
  UNIQUE KEY `payments_receipt_number_unique` (`receipt_number`),
  KEY `payments_order_id_foreign` (`order_id`),
  KEY `payments_installment_id_foreign` (`installment_id`),
  KEY `payments_user_id_foreign` (`user_id`),
  KEY `payments_reviewed_by_foreign` (`reviewed_by`),
  KEY `payments_driver_index` (`driver`),
  KEY `payments_status_index` (`status`),
  CONSTRAINT `payments_installment_id_foreign` FOREIGN KEY (`installment_id`) REFERENCES `installments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `payments_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `payments_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `payments_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `payments` WRITE;
/*!40000 ALTER TABLE `payments` DISABLE KEYS */;
INSERT INTO `payments` VALUES (1,'01M9X84GMWSHM7BANMNHBBR8PN','PAY-PITGUASH6WIHPJL5',1,1,4,'simulated_mobile_money','orange_money','SIM-5BDZPMEA9PX2',10000,'XOF','succeeded','+226 75672644',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'{\"simulator\": {\"reason\": null, \"decision\": \"approved\", \"operator\": \"orange_money\", \"decided_at\": \"2026-12-15T16:21:36+00:00\", \"expires_at\": \"2026-12-15T16:51:26+00:00\", \"transaction_id\": \"SIM-5BDZPMEA9PX2\"}}','2026-12-15 16:21:36','2026-12-15 16:21:26','2026-12-15 16:21:36');
/*!40000 ALTER TABLE `payments` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `permissions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `guard_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permissions_name_guard_name_unique` (`name`,`guard_name`)
) ENGINE=InnoDB AUTO_INCREMENT=57 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `permissions` WRITE;
/*!40000 ALTER TABLE `permissions` DISABLE KEYS */;
INSERT INTO `permissions` VALUES (1,'core.user.view','web','2026-12-12 14:34:16','2026-12-12 14:34:16'),(2,'core.user.manage','web','2026-12-12 14:34:16','2026-12-12 14:34:16'),(3,'core.role.manage','web','2026-12-12 14:34:16','2026-12-12 14:34:16'),(4,'core.module.manage','web','2026-12-12 14:34:16','2026-12-12 14:34:16'),(5,'core.setting.manage','web','2026-12-12 14:34:16','2026-12-12 14:34:16'),(6,'core.audit.view','web','2026-12-12 14:34:16','2026-12-12 14:34:16'),(7,'subscriptions.plan.manage','web','2026-12-12 14:34:16','2026-12-12 14:34:16'),(8,'subscriptions.subscription.view','web','2026-12-12 14:34:16','2026-12-12 14:34:16'),(9,'certificates.certificate.view','web','2026-12-12 14:34:16','2026-12-12 14:34:16'),(10,'certificates.certificate.manage','web','2026-12-12 14:34:16','2026-12-12 14:34:16'),(11,'certificates.template.manage','web','2026-12-12 14:34:16','2026-12-12 14:34:16'),(12,'commerce.order.view','web','2026-12-12 14:34:16','2026-12-12 14:34:16'),(13,'commerce.order.manage','web','2026-12-12 14:34:16','2026-12-12 14:34:16'),(14,'commerce.coupon.view','web','2026-12-12 14:34:16','2026-12-12 14:34:16'),(15,'commerce.coupon.manage','web','2026-12-12 14:34:17','2026-12-12 14:34:17'),(16,'commerce.refund.create','web','2026-12-12 14:34:17','2026-12-12 14:34:17'),(17,'commerce.gateway.manage','web','2026-12-12 14:34:17','2026-12-12 14:34:17'),(18,'builder.page.view','web','2026-12-12 14:34:17','2026-12-12 14:34:17'),(19,'builder.page.manage','web','2026-12-12 14:34:17','2026-12-12 14:34:17'),(20,'builder.page.publish','web','2026-12-12 14:34:17','2026-12-12 14:34:17'),(21,'builder.form.manage','web','2026-12-12 14:34:17','2026-12-12 14:34:17'),(22,'builder.media.manage','web','2026-12-12 14:34:17','2026-12-12 14:34:17'),(23,'builder.menu.manage','web','2026-12-12 14:34:17','2026-12-12 14:34:17'),(24,'lms.course.view','web','2026-12-12 14:34:17','2026-12-12 14:34:17'),(25,'lms.course.manage','web','2026-12-12 14:34:17','2026-12-12 14:34:17'),(26,'lms.course.publish','web','2026-12-12 14:34:17','2026-12-12 14:34:17'),(27,'lms.review.moderate','web','2026-12-12 14:34:17','2026-12-12 14:34:17'),(28,'crm.lead.view','web','2026-12-12 14:34:17','2026-12-12 14:34:17'),(29,'crm.lead.manage','web','2026-12-12 14:34:17','2026-12-12 14:34:17'),(30,'crm.quote.manage','web','2026-12-12 14:34:17','2026-12-12 14:34:17'),(31,'crm.mission.manage','web','2026-12-12 14:34:17','2026-12-12 14:34:17'),(32,'ia.settings.manage','web','2026-12-12 14:34:17','2026-12-12 14:34:17'),(33,'ia.usage.view','web','2026-12-12 14:34:17','2026-12-12 14:34:17'),(34,'live.session.manage','web','2026-12-12 14:34:17','2026-12-12 14:34:17'),(35,'metier.diagnostic.view','web','2026-12-12 14:34:17','2026-12-12 14:34:17'),(36,'metier.diagnostic.manage','web','2026-12-12 14:34:17','2026-12-12 14:34:17'),(37,'metier.mystery.view','web','2026-12-12 14:34:17','2026-12-12 14:34:17'),(38,'metier.mystery.manage','web','2026-12-12 14:34:17','2026-12-12 14:34:17'),(39,'metier.coaching.view','web','2026-12-12 14:34:17','2026-12-12 14:34:17'),(40,'metier.coaching.manage','web','2026-12-12 14:34:17','2026-12-12 14:34:17'),(41,'metier.session.view','web','2026-12-12 14:34:18','2026-12-12 14:34:18'),(42,'metier.session.manage','web','2026-12-12 14:34:18','2026-12-12 14:34:18'),(43,'metier.charter.view','web','2026-12-12 14:34:18','2026-12-12 14:34:18'),(44,'metier.charter.manage','web','2026-12-12 14:34:18','2026-12-12 14:34:18'),(45,'metier.survey.view','web','2026-12-12 14:34:18','2026-12-12 14:34:18'),(46,'metier.survey.manage','web','2026-12-12 14:34:18','2026-12-12 14:34:18'),(47,'notifications.template.manage','web','2026-12-12 14:34:18','2026-12-12 14:34:18'),(48,'notifications.announcement.manage','web','2026-12-12 14:34:18','2026-12-12 14:34:18'),(49,'notifications.support.manage','web','2026-12-12 14:34:18','2026-12-12 14:34:18'),(50,'offers.offer.view','web','2026-12-12 14:34:18','2026-12-12 14:34:18'),(51,'offers.offer.manage','web','2026-12-12 14:34:18','2026-12-12 14:34:18'),(52,'organisation.account.manage','web','2026-12-12 14:34:18','2026-12-12 14:34:18'),(53,'programmes.programme.view','web','2026-12-12 14:34:18','2026-12-12 14:34:18'),(54,'programmes.programme.manage','web','2026-12-12 14:34:18','2026-12-12 14:34:18'),(55,'cms.page.view','web','2026-12-12 14:34:18','2026-12-12 14:34:18'),(56,'cms.page.manage','web','2026-12-12 14:34:18','2026-12-12 14:34:18');
/*!40000 ALTER TABLE `permissions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `programme_instructor`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `programme_instructor` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `programme_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `programme_instructor_programme_id_user_id_unique` (`programme_id`,`user_id`),
  KEY `programme_instructor_user_id_foreign` (`user_id`),
  CONSTRAINT `programme_instructor_programme_id_foreign` FOREIGN KEY (`programme_id`) REFERENCES `programmes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `programme_instructor_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `programme_instructor` WRITE;
/*!40000 ALTER TABLE `programme_instructor` DISABLE KEYS */;
INSERT INTO `programme_instructor` VALUES (1,1,2),(2,2,2),(3,3,2);
/*!40000 ALTER TABLE `programme_instructor` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `programmes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `programmes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `badge` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Étiquette courte des cartes (ex. PCMS)',
  `color` varchar(9) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Couleur du bandeau des cartes',
  `subtitle` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sectors` json DEFAULT NULL,
  `outcomes` json DEFAULT NULL,
  `weekly_content` json DEFAULT NULL,
  `compliance` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tools` json DEFAULT NULL,
  `prerequisites` text COLLATE utf8mb4_unicode_ci,
  `visual_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `price` int unsigned DEFAULT NULL COMMENT 'FCFA ; null = tarif communiqué prochainement',
  `currency` char(3) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'XOF',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `is_featured` tinyint(1) NOT NULL DEFAULT '0',
  `position` int unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `programmes_ulid_unique` (`ulid`),
  UNIQUE KEY `programmes_slug_unique` (`slug`),
  KEY `programmes_status_index` (`status`),
  KEY `programmes_is_featured_index` (`is_featured`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `programmes` WRITE;
/*!40000 ALTER TABLE `programmes` DISABLE KEYS */;
INSERT INTO `programmes` VALUES (1,'01M9NAT8RRQRF8N2QBEBRDP75B','Créer et faire agréer une mutuelle sociale','creer-et-faire-agreer-une-mutuelle-sociale','UEMOA','#6E5013','Repartez avec un dossier d’agrément complet, adossé à une étude de faisabilité et à des statuts conformes au règlement UEMOA.','[\"Mutualité sociale\", \"Protection sociale\"]','[\"Réaliser l’étude de faisabilité et calculer la cotisation d’équilibre\", \"Rédiger des statuts et un règlement intérieur conformes UEMOA\", \"Monter et déposer un dossier d’agrément complet\"]','[{\"week\": \"1\", \"theme\": \"La mutuelle sociale dans le règlement n°07/2009/CM/UEMOA\", \"sessions\": \"Lun. 11 et mer. 13 janv.\"}, {\"week\": \"2\", \"theme\": \"Groupe cible, besoins et services couverts\", \"sessions\": \"Lun. 18 et mer. 20 janv.\"}, {\"week\": \"3 à 5\", \"theme\": \"Étude de faisabilité et cotisation d’équilibre\", \"sessions\": \"Janvier – février\"}, {\"week\": \"6 à 9\", \"theme\": \"Statuts, règlement intérieur et organes de gestion\", \"sessions\": \"Février – mars\"}, {\"week\": \"10 à 12\", \"theme\": \"Dossier d’agrément, dépôt et validation finale\", \"sessions\": \"Mars – 2 avril\"}]','Conforme au règlement n°07/2009/CM/UEMOA','[\"Supports de chaque séance (PDF)\", \"Enregistrements des 24 séances\", \"Modèles et fiches pratiques\", \"Groupe d’échange de la cohorte\"]','Aucun diplôme exigé. Une connexion Internet permettant de suivre une visioconférence Zoom et un ordinateur ou un téléphone.',NULL,150000,'XOF','published',1,1,'2026-12-12 14:34:21','2026-12-12 14:34:21',NULL),(2,'01M9NAT970FKF9SYBRVGRRT6EQ','Comptabilité des mutuelles sociales : le Plan Comptable des Mutuelles Sociales (PCMS)','comptabilite-des-mutuelles-sociales-pcms','PCMS','#0A325D','Tenez une comptabilité conforme au PCMS et produisez des états financiers recevables par l’autorité de tutelle.','[\"Mutualité sociale\"]','[\"Tenir la comptabilité conformément au PCMS\", \"Produire bilan, compte de résultat et annexe recevables par la tutelle\", \"Repérer et corriger les erreurs d’imputation\"]','[{\"week\": \"1\", \"theme\": \"Cadre comptable des mutuelles et structure du PCMS\", \"sessions\": \"Lun. 22 et mer. 24 mars\"}, {\"week\": \"2\", \"theme\": \"Plan de comptes et règles d’imputation\", \"sessions\": \"Lun. 29 et mer. 31 mars\"}, {\"week\": \"3 à 9\", \"theme\": \"Opérations courantes, cotisations, prestations, clôture\", \"sessions\": \"Avril – mai\"}, {\"week\": \"10 à 12\", \"theme\": \"États financiers, annexe, correction d’erreurs, validation finale\", \"sessions\": \"Mai – 9 juin\"}]','Plan Comptable des Mutuelles Sociales (PCMS) de l’UEMOA','[\"Supports de chaque séance (PDF)\", \"Enregistrements des 24 séances\", \"Modèles et fiches pratiques\", \"Groupe d’échange de la cohorte\"]','Aucun diplôme exigé. Une connexion Internet permettant de suivre une visioconférence Zoom et un ordinateur ou un téléphone.',NULL,150000,'XOF','published',1,2,'2026-12-12 14:34:21','2026-12-12 14:34:21',NULL),(3,'01M9NAT9JZA5G1EMYXA3W1Y074','Fondamentaux de la protection sociale et couverture sanitaire universelle','fondamentaux-protection-sociale-csu','UEMOA','#1F4E5F','Cartographiez le système de protection sociale de votre pays et dégagez ses priorités, avec 12 outils pratiques.','[\"Protection sociale et CSU\"]','[\"Maîtriser le vocabulaire : assurance, assistance, services sociaux\", \"Savoir qui est couvert et pourquoi\", \"Cartographier le système de son pays et en dégager les priorités\"]','[{\"week\": \"1 à 3\", \"theme\": \"Notions clés : assurance, assistance, services sociaux\", \"sessions\": \"Mars – avril\"}, {\"week\": \"4 à 7\", \"theme\": \"Couverture sanitaire universelle : qui est couvert et pourquoi\", \"sessions\": \"Avril – mai\"}, {\"week\": \"8 à 12\", \"theme\": \"Cartographie nationale, priorités et validation finale\", \"sessions\": \"Mai – 10 juin\"}]','Conforme au règlement n°07/2009/CM/UEMOA','[\"12 outils pratiques de diagnostic et de cartographie\", \"Supports de chaque séance (PDF)\", \"Enregistrements des 24 séances\"]','Aucun diplôme exigé. Une connexion Internet permettant de suivre une visioconférence Zoom et un ordinateur ou un téléphone.',NULL,150000,'XOF','published',1,3,'2026-12-12 14:34:22','2026-12-12 14:34:22',NULL);
/*!40000 ALTER TABLE `programmes` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `quote_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `quote_requests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `reference` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'new',
  `organization_name` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `organization_type` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `location` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `participants` int unsigned NOT NULL,
  `sites` int unsigned NOT NULL DEFAULT '1',
  `needs` json DEFAULT NULL,
  `formula_slug` varchar(160) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `items` json DEFAULT NULL,
  `objectives` text COLLATE utf8mb4_unicode_ci,
  `calendar_constraints` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `contact_name` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `contact_role` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `contact_phone` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `contact_email` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `meeting_mode` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'online',
  `meeting_at` timestamp NULL DEFAULT NULL,
  `consented_at` timestamp NULL DEFAULT NULL,
  `source` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'site',
  `internal_notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `quote_requests_ulid_unique` (`ulid`),
  UNIQUE KEY `quote_requests_reference_unique` (`reference`),
  KEY `quote_requests_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `quote_requests` WRITE;
/*!40000 ALTER TABLE `quote_requests` DISABLE KEYS */;
/*!40000 ALTER TABLE `quote_requests` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `refunds`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `refunds` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `order_id` bigint unsigned NOT NULL,
  `payment_id` bigint unsigned DEFAULT NULL,
  `amount` bigint unsigned NOT NULL,
  `reason` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `revoked_item_ids` json DEFAULT NULL,
  `driver_status` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `refunds_ulid_unique` (`ulid`),
  KEY `refunds_order_id_foreign` (`order_id`),
  KEY `refunds_payment_id_foreign` (`payment_id`),
  KEY `refunds_created_by_foreign` (`created_by`),
  CONSTRAINT `refunds_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `refunds_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `refunds_payment_id_foreign` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `refunds` WRITE;
/*!40000 ALTER TABLE `refunds` DISABLE KEYS */;
/*!40000 ALTER TABLE `refunds` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `reminder_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `reminder_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `cohort_session_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `kind` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '24h ou 1h',
  `sent_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `reminder_logs_unique` (`cohort_session_id`,`user_id`,`kind`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `reminder_logs` WRITE;
/*!40000 ALTER TABLE `reminder_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `reminder_logs` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `role_has_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `role_has_permissions` (
  `permission_id` bigint unsigned NOT NULL,
  `role_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`permission_id`,`role_id`),
  KEY `role_has_permissions_role_id_foreign` (`role_id`),
  CONSTRAINT `role_has_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `role_has_permissions_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `role_has_permissions` WRITE;
/*!40000 ALTER TABLE `role_has_permissions` DISABLE KEYS */;
/*!40000 ALTER TABLE `role_has_permissions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `roles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `guard_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_name_guard_name_unique` (`name`,`guard_name`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `roles` WRITE;
/*!40000 ALTER TABLE `roles` DISABLE KEYS */;
INSERT INTO `roles` VALUES (1,'super-admin','web','2026-12-12 14:34:18','2026-12-12 14:34:18'),(2,'staff','web','2026-12-12 14:34:18','2026-12-12 14:34:18'),(3,'instructor','web','2026-12-12 14:34:18','2026-12-12 14:34:18'),(4,'organization','web','2026-12-12 14:34:18','2026-12-12 14:34:18'),(5,'student','web','2026-12-12 14:34:18','2026-12-12 14:34:18'),(6,'mystery-visitor','web','2026-12-12 14:34:18','2026-12-12 14:34:18');
/*!40000 ALTER TABLE `roles` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `settings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `group` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'general',
  `key` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` json DEFAULT NULL,
  `is_secret` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `settings_key_unique` (`key`),
  KEY `settings_group_index` (`group`)
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `settings` WRITE;
/*!40000 ALTER TABLE `settings` DISABLE KEYS */;
INSERT INTO `settings` VALUES (1,'commerce','commerce.gateway.simulated_mobile_money.enabled','{\"v\": true}',0,'2026-12-12 14:34:23','2026-12-12 14:34:23'),(2,'commerce','commerce.gateway.simulated_mobile_money.mode','{\"v\": \"test\"}',0,'2026-12-12 14:34:23','2026-12-12 14:34:23'),(3,'commerce','commerce.gateway.bank_transfer.enabled','{\"v\": true}',0,'2026-12-12 14:34:23','2026-12-12 14:34:23'),(4,'commerce','commerce.gateway.bank_transfer.mode','{\"v\": \"live\"}',0,'2026-12-12 14:34:23','2026-12-12 14:34:23'),(5,'commerce','commerce.gateway.bank_transfer.beneficiary','{\"v\": \"PRIME RISE ACADEMY\"}',0,'2026-12-12 14:34:23','2026-12-12 14:34:23'),(6,'commerce','commerce.gateway.bank_transfer.bank_name','{\"v\": \"Banque à compléter (coordonnées fictives)\"}',0,'2026-12-12 14:34:23','2026-12-12 14:34:23'),(7,'commerce','commerce.gateway.bank_transfer.iban','{\"v\": \"BF00 0000 0000 0000 0000 0000 000 (à compléter)\"}',0,'2026-12-12 14:34:23','2026-12-12 14:34:23'),(8,'commerce','commerce.gateway.bank_transfer.bic','{\"v\": \"à compléter\"}',0,'2026-12-12 14:34:23','2026-12-12 14:34:23'),(9,'commerce','commerce.gateway.manual_cash.enabled','{\"v\": true}',0,'2026-12-12 14:34:23','2026-12-12 14:34:23'),(10,'legal','commerce.tax_rate','{\"v\": \"0\"}',0,'2026-12-12 14:34:23','2026-12-15 16:49:57'),(11,'ia','ia.enabled','{\"v\": true}',0,'2026-12-12 14:34:28','2026-12-12 14:34:28'),(12,'ia','ia.driver','{\"v\": \"simulated\"}',0,'2026-12-12 14:34:28','2026-12-12 14:34:28'),(13,'ia','ia.features','{\"v\": [\"plan\", \"lesson\", \"quiz\", \"summary\", \"rephrase\", \"qa\", \"path\"]}',0,'2026-12-12 14:34:28','2026-12-12 14:34:28'),(14,'liveclass','liveclass.driver','{\"v\": \"simulated\"}',0,'2026-12-12 14:34:28','2026-12-12 14:34:28'),(15,'liveclass','liveclass.presence_threshold','{\"v\": 70}',0,'2026-12-12 14:34:28','2026-12-12 14:34:28'),(16,'liveclass','liveclass.auto_create','{\"v\": false}',0,'2026-12-12 14:34:28','2026-12-12 14:34:28'),(17,'appearance','active_home','{\"v\": \"institutionnel\"}',0,'2026-12-14 14:22:07','2026-12-15 18:27:08'),(18,'auth','google_login_enabled','{\"v\": true}',0,'2026-12-15 16:24:12','2026-12-15 16:49:57'),(19,'auth','google_login_client_id','{\"v\": \"730861171181-r4ii8pa4460672n554jdcgf49a0nckgb.apps.googleusercontent.com\"}',0,'2026-12-15 16:24:12','2026-12-15 16:49:57'),(20,'auth','google_login_client_secret','{\"v\": \"eyJpdiI6Ik83VFo5b1dZcklUQTBhbDI3U3BkbkE9PSIsInZhbHVlIjoibEhvU0o1R2lJNG5Ea3FxOFA0OGFIUTliQzJzU3ovRS83YWtrZ0piUDVUcnNRMWI0NUJQR2Z2ZGVlZWlLVVFneiIsIm1hYyI6ImEwZmQxY2ZlMjBmYjYyMjhmMDc1YjIwNDY5NTc2YTIzZjYyNDRkYmY0OGFmMzEzNDI3MmZhOThmMDAzZTFkZDEiLCJ0YWciOiIifQ==\"}',1,'2026-12-15 16:24:12','2026-12-15 17:42:53'),(21,'identity','logo_with_name','{\"v\": true}',0,'2026-12-15 16:49:57','2026-12-15 16:49:57'),(22,'maintenance','maintenance_enabled','{\"v\": false}',0,'2026-12-15 16:49:57','2026-12-15 16:49:57');
/*!40000 ALTER TABLE `settings` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `site_faqs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `site_faqs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `theme` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `question` varchar(300) COLLATE utf8mb4_unicode_ci NOT NULL,
  `answer` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `position` smallint unsigned NOT NULL DEFAULT '0',
  `is_published` tinyint(1) NOT NULL DEFAULT '1',
  `show_on_home` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `site_faqs_ulid_unique` (`ulid`),
  KEY `site_faqs_theme_index` (`theme`),
  KEY `site_faqs_is_published_index` (`is_published`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `site_faqs` WRITE;
/*!40000 ALTER TABLE `site_faqs` DISABLE KEYS */;
INSERT INTO `site_faqs` VALUES (1,'01M9NATJHGBSE7WRQNA0ZSWMCS','Inscription et paiement','Comment payer ma formation ?','Par Orange Money, Moov Money, carte bancaire ou virement. Pour les formules d’accompagnement, le paiement se fait 50 % à la signature et 50 % à la fin.',1,1,1,'2026-12-12 14:34:31','2026-12-12 14:34:31'),(2,'01M9NATJJBKX241X95C6QD818H','Inscription et paiement','Puis-je obtenir une facture au nom de mon organisation ?','Oui. Indiquez le nom de votre structure lors de l’inscription ou de la demande de devis : la facture est établie à son nom et disponible dans votre espace.',2,1,0,'2026-12-12 14:34:31','2026-12-12 14:34:31'),(3,'01M9NATJK3NDRVTMYZN7A2KF32','Inscription et paiement','Quand mon accès est-il ouvert ?','Dès la confirmation de votre paiement. Vous recevez un e-mail et retrouvez la formation dans votre espace apprenant.',3,1,0,'2026-12-12 14:34:31','2026-12-12 14:34:31'),(4,'01M9NATJKPTF6WBPZQ17JFCCEK','Certificats','Comment le certificat est-il délivré ?','Selon les règles de chaque programme : présence aux séances en direct (80 % pour les certificats de 12 semaines) et validation finale. Il est téléchargeable dans votre espace.',4,1,0,'2026-12-12 14:34:31','2026-12-12 14:34:31'),(5,'01M9NATJM47EPXA6BRNA9GKRFR','Certificats','Comment un employeur vérifie-t-il mon certificat ?','Chaque certificat porte un numéro unique et un QR code. Toute personne peut vérifier son authenticité sur la page « Vérifier un certificat », sans voir d’autres données personnelles.',5,1,0,'2026-12-12 14:34:31','2026-12-12 14:34:31'),(6,'01M9NATJMNQ13TTTP1SRV4A59J','Certificats','Les programmes sont-ils conformes au cadre régional ?','Oui. Les programmes sur la mutualité s’appuient sur le règlement n°07/2009/CM/UEMOA et sur les textes nationaux en vigueur.',6,1,0,'2026-12-12 14:34:31','2026-12-12 14:34:31'),(7,'01M9NATJNCM25H43PQM7BED9TY','Séances en direct','Les séances en direct sont-elles enregistrées ?','Oui. Chaque séance sur Zoom est enregistrée et publiée dans votre espace, pour suivre le programme en autonomie.',7,1,1,'2026-12-12 14:34:31','2026-12-12 14:34:31'),(8,'01M9NATJP5TVF0HWW5HF2TYQCW','Séances en direct','À quelle heure ont lieu les séances ?','Le soir, de 19 h à 20 h (GMT, heure de Ouagadougou), deux fois par semaine selon le programme. L’heure locale de votre pays est affichée sur l’agenda.',8,1,0,'2026-12-12 14:34:31','2026-12-12 14:34:31'),(9,'01M9NATJPZFKVMGZAZ3JXKV0FH','Séances en direct','Ma connexion est faible : puis-je suivre quand même ?','Oui. Les vidéos sont légères et adaptées à la 3G, et les enregistrements restent disponibles si vous manquez une séance.',9,1,0,'2026-12-12 14:34:31','2026-12-12 14:34:31'),(10,'01M9NATJQQYGGCXRXDWNEWRV52','Organisations','Proposez-vous des tarifs de groupe pour une organisation ?','Oui. Les formules sectorielles et les inscriptions d’équipe bénéficient de tarifs de groupe. Demandez un devis : le premier entretien de cadrage est offert.',10,1,1,'2026-12-12 14:34:31','2026-12-12 14:34:31'),(11,'01M9NATJRNEDZDMAGEWN6V32WN','Organisations','Pouvez-vous intervenir dans nos locaux ?','Oui, à Ouagadougou, à Bobo-Dioulasso et ailleurs en Afrique de l’Ouest selon le devis, ou entièrement en ligne.',11,1,0,'2026-12-12 14:34:31','2026-12-12 14:34:31'),(12,'01M9NATJSDTJJ3S842QWHD6MZQ','Organisations','Comment suivre la progression de nos collaborateurs ?','L’espace organisation affiche la progression, la présence et les certificats de chaque collaborateur inscrit, ainsi que les indicateurs d’impact de l’accompagnement.',12,1,0,'2026-12-12 14:34:31','2026-12-12 14:34:31');
/*!40000 ALTER TABLE `site_faqs` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `site_key_figures`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `site_key_figures` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `suffix` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `label` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `position` smallint unsigned NOT NULL DEFAULT '0',
  `is_published` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `site_key_figures_ulid_unique` (`ulid`),
  KEY `site_key_figures_is_published_index` (`is_published`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `site_key_figures` WRITE;
/*!40000 ALTER TABLE `site_key_figures` DISABLE KEYS */;
INSERT INTO `site_key_figures` VALUES (1,'01M9NATJA2BX9QV61DVBQ8RJ0P','17','ans','d’expérience en mutualité et protection sociale',1,1,'2026-12-12 14:34:31','2026-12-12 14:34:31'),(2,'01M9NATJAEJVTJJXHSY4VYC53Y','2013',NULL,'formatrice depuis',2,1,'2026-12-12 14:34:31','2026-12-12 14:34:31'),(3,'01M9NATJAXTS0F8R9ZYGS3Q6G7',NULL,NULL,'organisations accompagnées (à compléter)',3,0,'2026-12-12 14:34:31','2026-12-12 14:34:31'),(4,'01M9NATJBE6XT0MVCQK35J2FAJ',NULL,NULL,'professionnels formés (à compléter)',4,0,'2026-12-12 14:34:31','2026-12-12 14:34:31');
/*!40000 ALTER TABLE `site_key_figures` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `site_pages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `site_pages` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(140) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `summary` varchar(300) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `body` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `needs_legal_review` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `site_pages_ulid_unique` (`ulid`),
  UNIQUE KEY `site_pages_slug_unique` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `site_pages` WRITE;
/*!40000 ALTER TABLE `site_pages` DISABLE KEYS */;
INSERT INTO `site_pages` VALUES (1,'01M9NAS9BF5YYMGXEQT3TTF259','mentions-legales','Mentions légales','Éditeur, hébergeur et propriété intellectuelle du site PRIME RISE ACADEMY.','<p><strong>Texte provisoire, à faire valider par un juriste avant la mise en ligne.</strong> Les éléments entre crochets sont à compléter.</p><h2>Éditeur du site</h2><p>PRIME RISE ACADEMY, cabinet de formation, d’accompagnement et de transformation, Ouagadougou, Burkina Faso.<br>Forme juridique : [à compléter] · RCCM : [à compléter] · IFU : [à compléter].<br>Directrice de la publication : Aissata Aisha BELEM épouse SOULAMA, fondatrice et gérante.<br>Contact : +226 66 37 94 84 (téléphone et WhatsApp) · aishabelem2022@gmail.com.</p><h2>Hébergement</h2><p>Hébergeur : [nom, adresse et téléphone de l’hébergeur à compléter après son choix].</p><h2>Propriété intellectuelle</h2><p>Les textes, programmes, supports de formation, logos et visuels publiés sur ce site sont la propriété de PRIME RISE ACADEMY ou utilisés avec l’accord de leurs auteurs. Toute reproduction sans autorisation écrite est interdite.</p><h2>Responsabilité</h2><p>Les informations publiées sont fournies à titre indicatif. Les textes réglementaires cités (notamment le règlement n°07/2009/CM/UEMOA) font foi dans leur version officielle.</p>',1,'2026-12-12 14:33:49','2026-12-12 14:33:49',NULL),(2,'01M9NAS9CH2KMC2JNQ5AP8VY3K','confidentialite','Politique de confidentialité','Comment PRIME RISE ACADEMY collecte, utilise et protège vos données personnelles.','<p><strong>Texte provisoire, à faire valider par un juriste avant la mise en ligne.</strong> Les éléments entre crochets sont à compléter.</p><h2>Responsable du traitement</h2><p>PRIME RISE ACADEMY, Ouagadougou, Burkina Faso, représentée par sa gérante. Contact pour toute question relative à vos données : aishabelem2022@gmail.com.</p><h2>Données collectées et finalités</h2><ul><li><strong>Formulaire de contact</strong> : nom, e-mail, téléphone facultatif, message, pour répondre à votre demande.</li><li><strong>Demande de devis</strong> : organisation, besoins, coordonnées professionnelles et créneau souhaité, pour préparer l’entretien de cadrage et le devis.</li><li><strong>Lettre d’information</strong> : adresse e-mail, avec votre consentement confirmé par e-mail (double confirmation).</li><li><strong>Compte apprenant ou organisation</strong> : identité, progression, résultats et certificats, pour délivrer les formations.</li><li><strong>Paiements</strong> : références de transaction ; les numéros de carte et de compte mobile sont traités par le prestataire de paiement, jamais par PRIME RISE ACADEMY.</li></ul><p>Seules les données nécessaires sont collectées. Les contenus de coaching et de diagnostic sont confidentiels.</p><h2>Durées de conservation</h2><p>Prospects non convertis : 3 ans après le dernier contact. Journaux techniques : 12 mois. Comptes inactifs : notification puis anonymisation après 3 ans. Factures : durée légale de conservation comptable. [Durées à confirmer.]</p><h2>Destinataires et sous-traitants</h2><p>Vos données sont destinées à l’équipe de PRIME RISE ACADEMY. Liste des sous-traitants (hébergeur, envoi d’e-mails, paiement, visioconférence) : [à compléter].</p><h2>Vos droits</h2><p>Vous disposez d’un droit d’accès, de rectification, de suppression et d’opposition, ainsi que du droit de retirer votre consentement à tout moment (lien de désinscription dans chaque lettre). Écrivez-nous à l’adresse ci-dessus.</p><h2>Cadre légal et autorité de contrôle</h2><p>Le traitement relève de la législation burkinabè sur la protection des données personnelles. Texte applicable et autorité compétente à confirmer : la loi n°001-2021/AN a été annoncée comme remplacée par la loi n°037-2026/ALP. [À vérifier par un juriste.]</p><h2>Cookies</h2><p>Voir notre politique cookies.</p>',1,'2026-12-12 14:33:49','2026-12-12 14:33:49',NULL),(3,'01M9NAS9CRMAJFDKQZ1S6A7DQK','cgv','Conditions générales de vente','Conditions applicables aux inscriptions, formules et prestations de PRIME RISE ACADEMY.','<p><strong>Texte provisoire, à faire valider par un juriste avant la mise en ligne.</strong> Les éléments entre crochets sont à compléter.</p><h2>Objet</h2><p>Les présentes conditions s’appliquent aux formations en ligne, programmes certifiants, ateliers, accompagnements et coachings proposés par PRIME RISE ACADEMY.</p><h2>Prix</h2><p>Les prix sont indiqués en francs CFA (FCFA), toutes taxes comprises le cas échéant [régime de TVA à préciser]. Les prestations « sur devis » font l’objet d’une proposition écrite.</p><h2>Paiement</h2><p>Moyens acceptés : Orange Money, Moov Money, carte bancaire et virement. Pour les formules d’accompagnement : 50 % à la signature et 50 % à la fin, sauf échéancier prévu au devis. L’accès à une formation en ligne est ouvert après confirmation du paiement.</p><h2>Certificats</h2><p>Le certificat est délivré selon les règles propres à chaque programme (présence, évaluations, validation finale). Il est vérifiable en ligne par QR code.</p><h2>Annulation et report</h2><p>[Conditions d’annulation, de report et de remboursement à définir et à faire valider.]</p><h2>Droit applicable</h2><p>Les présentes conditions sont soumises au droit burkinabè. [Juridiction compétente à préciser.]</p>',1,'2026-12-12 14:33:49','2026-12-12 14:33:49',NULL),(4,'01M9NAS9D05NH592VK3PEBW7MK','cookies','Politique cookies','Les cookies utilisés sur le site et la gestion de votre consentement.','<p><strong>Texte provisoire, à faire valider par un juriste avant la mise en ligne.</strong> Les éléments entre crochets sont à compléter.</p><h2>Qu’est-ce qu’un cookie ?</h2><p>Un cookie est un petit fichier déposé sur votre appareil lors de la visite d’un site. Aucun cookie non essentiel n’est déposé avant votre accord.</p><h2>Cookies utilisés</h2><ul><li><strong>Nécessaires</strong> (toujours actifs) : session, sécurité des formulaires, panier, mémorisation de votre choix de cookies.</li><li><strong>Mesure d’audience</strong> (avec votre accord) : statistiques de fréquentation anonymisées. [Outil à préciser.]</li><li><strong>Discussion en ligne</strong> (avec votre accord) : fenêtre de discussion instantanée. [Outil à préciser.]</li></ul><h2>Durée et modification de votre choix</h2><p>Votre choix est conservé 6 mois. Vous pouvez le modifier à tout moment avec le bouton « Gérer mes cookies » de cette page.</p>',1,'2026-12-12 14:33:49','2026-12-12 14:33:49',NULL);
/*!40000 ALTER TABLE `site_pages` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `site_post_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `site_post_categories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(140) COLLATE utf8mb4_unicode_ci NOT NULL,
  `position` smallint unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `site_post_categories_ulid_unique` (`ulid`),
  UNIQUE KEY `site_post_categories_slug_unique` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `site_post_categories` WRITE;
/*!40000 ALTER TABLE `site_post_categories` DISABLE KEYS */;
INSERT INTO `site_post_categories` VALUES (1,'01M9NATJV21Y38C21SSJM26RTW','Mutualité sociale','mutualite-sociale',1,'2026-12-12 14:34:31','2026-12-12 14:34:31'),(2,'01M9NATJVVJ6897QMZQDG1C2EF','Comptabilité des mutuelles','comptabilite-des-mutuelles',2,'2026-12-12 14:34:31','2026-12-12 14:34:31'),(3,'01M9NATJX1GC3SFD1SRGN69R3G','Protection sociale et CSU','protection-sociale-csu',3,'2026-12-12 14:34:31','2026-12-12 14:34:31');
/*!40000 ALTER TABLE `site_post_categories` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `site_posts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `site_posts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `post_category_id` bigint unsigned DEFAULT NULL,
  `author_id` bigint unsigned DEFAULT NULL,
  `title` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(220) COLLATE utf8mb4_unicode_ci NOT NULL,
  `excerpt` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `body` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `tags` json DEFAULT NULL,
  `reading_minutes` smallint unsigned NOT NULL DEFAULT '1',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `published_at` timestamp NULL DEFAULT NULL,
  `is_featured` tinyint(1) NOT NULL DEFAULT '0',
  `seo_title` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `seo_description` varchar(300) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cta_label` varchar(160) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cta_url` varchar(300) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `site_posts_ulid_unique` (`ulid`),
  UNIQUE KEY `site_posts_slug_unique` (`slug`),
  KEY `site_posts_post_category_id_foreign` (`post_category_id`),
  KEY `site_posts_author_id_foreign` (`author_id`),
  KEY `site_posts_status_index` (`status`),
  KEY `site_posts_published_at_index` (`published_at`),
  CONSTRAINT `site_posts_author_id_foreign` FOREIGN KEY (`author_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `site_posts_post_category_id_foreign` FOREIGN KEY (`post_category_id`) REFERENCES `site_post_categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `site_posts` WRITE;
/*!40000 ALTER TABLE `site_posts` DISABLE KEYS */;
INSERT INTO `site_posts` VALUES (1,'01M9NATJZM1X3H57ENRTZ470ZS',1,1,'Créer une mutuelle sociale : les étapes vers l’agrément','creer-une-mutuelle-sociale-les-etapes-vers-l-agrement','De l’étude de faisabilité au dossier d’agrément, le chemin d’une mutuelle conforme au règlement UEMOA.','<p>Une mutuelle sociale naît d’un besoin partagé : se protéger ensemble contre la maladie et les coups durs. Mais pour durer, elle doit respecter un cadre précis, fixé dans l’espace UEMOA par le règlement n°07/2009/CM/UEMOA et précisé par les textes nationaux.</p><h2>Pourquoi l’agrément change tout</h2><p>L’agrément reconnaît officiellement la mutuelle. Il lui donne une existence juridique, rassure les adhérents et les partenaires, et ouvre la porte aux conventions avec les prestataires de soins et aux dispositifs nationaux de couverture.</p><h2>Les étapes clés</h2><h3>1. L’étude de faisabilité</h3><p>Qui sont les futurs adhérents ? Quels risques couvrir ? Quelle cotisation est réaliste ? L’étude répond à ces questions avec des chiffres, et sert de base à toutes les décisions suivantes.</p><h3>2. L’assemblée générale constitutive</h3><p>Les membres fondateurs adoptent les statuts et le règlement intérieur, puis élisent les organes de gestion et de contrôle.</p><h3>3. Des statuts conformes</h3><p>Objet, garanties, droits et devoirs des membres, fonctionnement des organes, gestion financière : chaque point doit respecter le règlement régional. Un écart, même mineur, peut retarder l’agrément.</p><h3>4. Le dossier d’agrément</h3><p>Il rassemble les statuts, le règlement intérieur, le procès-verbal de l’assemblée constitutive, la liste des dirigeants et l’étude de faisabilité. Il est déposé auprès de l’autorité nationale chargée de la mutualité.</p><blockquote>Un dossier complet dès le premier dépôt fait gagner des mois.</blockquote><h2>À retenir</h2><ul><li>Partir des besoins réels des adhérents.</li><li>Rédiger des statuts conformes au règlement n°07/2009/CM/UEMOA.</li><li>Constituer un dossier complet avant le dépôt.</li></ul>','[\"mutualité\", \"agrément\", \"UEMOA\"]',2,'published','2026-12-09 08:00:00',1,NULL,NULL,'Allez plus loin avec nos programmes certifiants','/devis','2026-12-12 14:34:31','2026-12-12 14:34:31',NULL),(2,'01M9NATK0ASD5QGDF0SJHT6NG0',2,1,'Comptabilité des mutuelles : 5 erreurs d’imputation fréquentes','comptabilite-des-mutuelles-5-erreurs-d-imputation-frequentes','Cotisations, prestations, frais de gestion : les confusions qui faussent les états financiers selon le PCMS, et comment les corriger.','<p>Le plan comptable des mutuelles sociales (PCMS) donne un cadre commun aux mutuelles de l’espace UEMOA. Pourtant, quelques erreurs reviennent souvent et faussent la lecture des comptes par les élus comme par la tutelle.</p><h2>1. Confondre cotisations encaissées et cotisations acquises</h2><p>Une cotisation encaissée en décembre pour l’année suivante ne doit pas gonfler le résultat de l’exercice. Elle se rattache à la période qu’elle couvre.</p><h2>2. Mélanger prestations et frais de gestion</h2><p>Les remboursements de soins et les dépenses de fonctionnement n’ont pas la même nature. Les séparer permet de suivre le ratio de prestations, indicateur clé de la santé d’une mutuelle.</p><h2>3. Oublier les prestations à payer</h2><p>Les factures de soins reçues après la clôture mais relatives à l’exercice doivent être provisionnées.</p><h2>4. Négliger les fonds propres et réserves</h2><p>Les règles de constitution des réserves sont fixées par la réglementation. Leur suivi rigoureux protège la mutuelle en cas d’année difficile.</p><h2>5. Ne pas rapprocher la banque chaque mois</h2><p>Le rapprochement bancaire mensuel détecte tôt les écarts, les doublons et les oublis.</p><h2>À retenir</h2><p>Une imputation juste, un rapprochement mensuel et un calendrier de clôture partagé suffisent à éviter la plupart des corrections de fin d’année.</p>','[\"PCMS\", \"comptabilité\", \"états financiers\"]',2,'published','2026-12-02 08:00:00',0,NULL,NULL,'Allez plus loin avec nos programmes certifiants','/devis','2026-12-12 14:34:31','2026-12-12 14:34:31',NULL),(3,'01M9NATK0ZDFDBT8D15T7QP8T6',3,1,'CSU, AMU, mutualité : qui fait quoi ?','csu-amu-mutualite-qui-fait-quoi','Assurance, assistance, services sociaux : des mots qui circulent partout, souvent confondus. Petit guide pour s’y retrouver.','<p>Couverture sanitaire universelle, assurance maladie universelle, filets sociaux, mutualité : ces termes reviennent dans tous les échanges sur la santé et la protection sociale, mais ne désignent pas la même chose.</p><h2>La protection sociale, le cadre général</h2><p>Elle regroupe l’ensemble des mécanismes qui protègent les personnes face aux risques de la vie : maladie, vieillesse, accidents, chômage, pauvreté. Elle combine assurance (on cotise pour être couvert), assistance (l’État ou la solidarité aide les plus vulnérables) et services sociaux.</p><h2>La CSU, un objectif</h2><p>La couverture sanitaire universelle vise à ce que chacun accède aux soins dont il a besoin sans tomber dans la pauvreté. C’est un objectif de politique publique, pas un organisme.</p><h2>L’AMU, un régime</h2><p>L’assurance maladie universelle est l’un des outils pour atteindre la CSU : un régime obligatoire, organisé par l’État, avec ses règles d’affiliation, de cotisation et de prise en charge.</p><h2>La mutualité, un acteur de proximité</h2><p>Les mutuelles sociales, régies dans l’espace UEMOA par le règlement n°07/2009/CM/UEMOA, sont des groupements de personnes qui s’organisent pour se protéger ensemble. Elles peuvent compléter le régime obligatoire et jouer un rôle d’intermédiaire auprès des populations.</p><h2>À retenir</h2><ul><li>La CSU est l’objectif.</li><li>L’AMU est un régime public pour l’atteindre.</li><li>Les mutuelles sont des acteurs de proximité, complémentaires.</li></ul>','[\"CSU\", \"AMU\", \"protection sociale\"]',2,'published','2026-11-22 08:00:00',0,NULL,NULL,'Allez plus loin avec nos programmes certifiants','/devis','2026-12-12 14:34:31','2026-12-12 14:34:31',NULL);
/*!40000 ALTER TABLE `site_posts` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `site_testimonials`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `site_testimonials` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `author_name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `author_role` varchar(160) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `organization` varchar(160) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `location` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `quote` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `rating` tinyint unsigned NOT NULL DEFAULT '5',
  `position` smallint unsigned NOT NULL DEFAULT '0',
  `is_published` tinyint(1) NOT NULL DEFAULT '1',
  `is_example` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `site_testimonials_ulid_unique` (`ulid`),
  KEY `site_testimonials_is_published_index` (`is_published`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `site_testimonials` WRITE;
/*!40000 ALTER TABLE `site_testimonials` DISABLE KEYS */;
INSERT INTO `site_testimonials` VALUES (1,'01M9NATJCGT9T6K72GY8GAAZJR','Mariam Ouédraogo','Gestionnaire','Mutuelle sociale Wend-Panga','Ouagadougou, Burkina Faso','Après le certificat PCMS, j’ai repris toutes nos imputations de l’exercice. Nos états financiers ont été déposés à temps et sans remarque de la tutelle.',5,1,1,1,'2026-12-12 14:34:31','2026-12-12 14:34:31'),(2,'01M9NATJCY9WKNYB6H0EMQW0TX','Issouf Sawadogo','Pharmacien titulaire','Officine partenaire','Bobo-Dioulasso, Burkina Faso','L’atelier sur l’accueil et le tiers payant a changé l’ambiance au comptoir. Les rejets de factures ont nettement baissé en trois mois.',5,2,1,1,'2026-12-12 14:34:31','2026-12-12 14:34:31'),(3,'01M9NATJDDB9FFZNZ5NQGBTM9V','Salimata Traoré','Présidente','Union de mutuelles de santé','Koudougou, Burkina Faso','Nous avons enfin un dossier d’agrément complet, avec des statuts conformes au règlement UEMOA. L’accompagnement a été clair et patient.',5,3,1,1,'2026-12-12 14:34:31','2026-12-12 14:34:31'),(4,'01M9NATJEMBCKJF7XJTFZ8T4SS','Adama Compaoré','Chargé de programme protection sociale','Institution publique','Ouagadougou, Burkina Faso','Une formation qui fait la différence entre assurance, assistance et mutualité, avec des cas concrets de la sous-région. Nos équipes parlent désormais le même langage.',5,4,1,1,'2026-12-12 14:34:31','2026-12-12 14:34:31'),(5,'01M9NATJFFQQ2DBQTEW6DKS5C3','Rasmata Kaboré','Responsable des ressources humaines','Clinique privée','Ouagadougou, Burkina Faso','Le team building a permis de crever des abcès anciens. La charte d’équipe signée à la fin est affichée dans tous nos services.',5,5,1,1,'2026-12-12 14:34:31','2026-12-12 14:34:31'),(6,'01M9NATJG80CW9F05XNQC4G8SE','Boureima Zongo','Trésorier','Mutuelle communautaire','Kaya, Burkina Faso','Les séances du soir sur Zoom m’ont permis de suivre la formation sans quitter mon travail. Les enregistrements m’ont sauvé plus d’une fois.',5,6,1,1,'2026-12-12 14:34:31','2026-12-12 14:34:31');
/*!40000 ALTER TABLE `site_testimonials` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `subscription_payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `subscription_payments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `subscription_id` bigint unsigned NOT NULL,
  `order_id` bigint unsigned DEFAULT NULL COMMENT 'Module Commerce (sans clé étrangère)',
  `order_ulid` varchar(26) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `order_item_id` bigint unsigned NOT NULL,
  `amount` int unsigned NOT NULL DEFAULT '0',
  `kind` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'initial' COMMENT 'initial | trial | renewal',
  `period_start` datetime NOT NULL,
  `period_end` datetime NOT NULL,
  `refunded_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `subscription_payments_order_item_id_unique` (`order_item_id`),
  KEY `subscription_payments_subscription_id_foreign` (`subscription_id`),
  KEY `subscription_payments_order_id_index` (`order_id`),
  CONSTRAINT `subscription_payments_subscription_id_foreign` FOREIGN KEY (`subscription_id`) REFERENCES `subscriptions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `subscription_payments` WRITE;
/*!40000 ALTER TABLE `subscription_payments` DISABLE KEYS */;
/*!40000 ALTER TABLE `subscription_payments` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `subscription_plan_courses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `subscription_plan_courses` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `plan_id` bigint unsigned NOT NULL,
  `course_ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `subscription_plan_courses_plan_id_course_ulid_unique` (`plan_id`,`course_ulid`),
  KEY `subscription_plan_courses_course_ulid_index` (`course_ulid`),
  CONSTRAINT `subscription_plan_courses_plan_id_foreign` FOREIGN KEY (`plan_id`) REFERENCES `subscription_plans` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `subscription_plan_courses` WRITE;
/*!40000 ALTER TABLE `subscription_plan_courses` DISABLE KEYS */;
/*!40000 ALTER TABLE `subscription_plan_courses` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `subscription_plans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `subscription_plans` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(170) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `price` int unsigned NOT NULL COMMENT 'FCFA par période',
  `period` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'monthly',
  `trial_days` smallint unsigned NOT NULL DEFAULT '0',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `position` smallint unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `subscription_plans_ulid_unique` (`ulid`),
  UNIQUE KEY `subscription_plans_slug_unique` (`slug`),
  KEY `subscription_plans_status_index` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `subscription_plans` WRITE;
/*!40000 ALTER TABLE `subscription_plans` DISABLE KEYS */;
INSERT INTO `subscription_plans` VALUES (1,'01M9NATB4Y1A7HJKHME3XZEZ7F','Accès Académie','acces-academie-mensuel','Tous les cours en ligne de l’Académie, sans engagement, résiliable à tout moment.',15000,'monthly',0,'active',1,'2026-12-12 14:34:23','2026-12-12 14:34:23'),(2,'01M9NATB57HJ4Q6VCSDFWSGQYN','Accès Académie','acces-academie-annuel','Tous les cours en ligne de l’Académie pendant 12 mois : deux mois offerts par rapport au mensuel.',150000,'annual',0,'active',2,'2026-12-12 14:34:23','2026-12-12 14:34:23');
/*!40000 ALTER TABLE `subscription_plans` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `subscriptions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `subscriptions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `plan_id` bigint unsigned NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `started_at` datetime NOT NULL,
  `trial_ends_at` datetime DEFAULT NULL,
  `current_period_start` datetime NOT NULL,
  `current_period_end` datetime NOT NULL,
  `auto_renew` tinyint(1) NOT NULL DEFAULT '1',
  `cancelled_at` datetime DEFAULT NULL,
  `ended_at` datetime DEFAULT NULL COMMENT 'Fin immédiate (remboursement)',
  `reminder_sent_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `subscriptions_ulid_unique` (`ulid`),
  KEY `subscriptions_plan_id_foreign` (`plan_id`),
  KEY `subscriptions_user_id_plan_id_index` (`user_id`,`plan_id`),
  KEY `subscriptions_status_index` (`status`),
  KEY `subscriptions_current_period_end_index` (`current_period_end`),
  CONSTRAINT `subscriptions_plan_id_foreign` FOREIGN KEY (`plan_id`) REFERENCES `subscription_plans` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `subscriptions_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `subscriptions` WRITE;
/*!40000 ALTER TABLE `subscriptions` DISABLE KEYS */;
/*!40000 ALTER TABLE `subscriptions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `support_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `support_messages` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `support_ticket_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `body` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_internal` tinyint(1) NOT NULL DEFAULT '0',
  `attachments` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `support_messages_support_ticket_id_foreign` (`support_ticket_id`),
  KEY `support_messages_user_id_foreign` (`user_id`),
  CONSTRAINT `support_messages_support_ticket_id_foreign` FOREIGN KEY (`support_ticket_id`) REFERENCES `support_tickets` (`id`) ON DELETE CASCADE,
  CONSTRAINT `support_messages_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `support_messages` WRITE;
/*!40000 ALTER TABLE `support_messages` DISABLE KEYS */;
/*!40000 ALTER TABLE `support_messages` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `support_tickets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `support_tickets` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `assigned_to` bigint unsigned DEFAULT NULL,
  `subject` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `category` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'other',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `priority` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'normal',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `support_tickets_ulid_unique` (`ulid`),
  KEY `support_tickets_user_id_foreign` (`user_id`),
  KEY `support_tickets_assigned_to_foreign` (`assigned_to`),
  KEY `support_tickets_status_index` (`status`),
  CONSTRAINT `support_tickets_assigned_to_foreign` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `support_tickets_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `support_tickets` WRITE;
/*!40000 ALTER TABLE `support_tickets` DISABLE KEYS */;
/*!40000 ALTER TABLE `support_tickets` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `survey_invitations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `survey_invitations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `survey_id` bigint unsigned NOT NULL,
  `label` varchar(190) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `used_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `survey_invitations_ulid_unique` (`ulid`),
  KEY `survey_invitations_survey_id_foreign` (`survey_id`),
  CONSTRAINT `survey_invitations_survey_id_foreign` FOREIGN KEY (`survey_id`) REFERENCES `surveys` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `survey_invitations` WRITE;
/*!40000 ALTER TABLE `survey_invitations` DISABLE KEYS */;
/*!40000 ALTER TABLE `survey_invitations` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `survey_responses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `survey_responses` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `survey_id` bigint unsigned NOT NULL,
  `invitation_id` bigint unsigned DEFAULT NULL,
  `respondent` varchar(190) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `answers` json NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `survey_responses_invitation_id_unique` (`invitation_id`),
  KEY `survey_responses_survey_id_foreign` (`survey_id`),
  CONSTRAINT `survey_responses_survey_id_foreign` FOREIGN KEY (`survey_id`) REFERENCES `surveys` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `survey_responses` WRITE;
/*!40000 ALTER TABLE `survey_responses` DISABLE KEYS */;
INSERT INTO `survey_responses` VALUES (1,1,NULL,NULL,'{\"q1\": 3, \"q2\": 2, \"q3\": \"Peut-être\", \"q4\": \"Trop d’attente.\"}','2026-12-12 14:34:29','2026-12-12 14:34:29'),(2,1,NULL,NULL,'{\"q1\": 4, \"q2\": 2, \"q3\": \"Oui\"}','2026-12-12 14:34:29','2026-12-12 14:34:29'),(3,1,NULL,NULL,'{\"q1\": 3, \"q2\": 3, \"q3\": \"Peut-être\"}','2026-12-12 14:34:29','2026-12-12 14:34:29'),(4,1,NULL,NULL,'{\"q1\": 2, \"q2\": 2, \"q3\": \"Non\", \"q4\": \"Personne ne m’a salué.\"}','2026-12-12 14:34:29','2026-12-12 14:34:29'),(5,1,NULL,NULL,'{\"q1\": 4, \"q2\": 3, \"q3\": \"Oui\"}','2026-12-12 14:34:29','2026-12-12 14:34:29'),(6,2,NULL,NULL,'{\"q1\": 4, \"q2\": 4, \"q3\": \"Oui\", \"q4\": \"Accueil bien meilleur.\"}','2026-12-12 14:34:29','2026-12-12 14:34:29'),(7,2,NULL,NULL,'{\"q1\": 5, \"q2\": 3, \"q3\": \"Oui\"}','2026-12-12 14:34:29','2026-12-12 14:34:29'),(8,2,NULL,NULL,'{\"q1\": 4, \"q2\": 4, \"q3\": \"Oui\"}','2026-12-12 14:34:29','2026-12-12 14:34:29'),(9,2,NULL,NULL,'{\"q1\": 4, \"q2\": 3, \"q3\": \"Peut-être\"}','2026-12-12 14:34:29','2026-12-12 14:34:29'),(10,2,NULL,NULL,'{\"q1\": 5, \"q2\": 4, \"q3\": \"Oui\", \"q4\": \"Merci à l’équipe.\"}','2026-12-12 14:34:29','2026-12-12 14:34:29');
/*!40000 ALTER TABLE `survey_responses` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `surveys`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `surveys` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `anonymous` tinyint(1) NOT NULL DEFAULT '1',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `questions` json NOT NULL,
  `before_survey_id` bigint unsigned DEFAULT NULL,
  `organization_id` bigint unsigned DEFAULT NULL,
  `mission_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `surveys_ulid_unique` (`ulid`),
  KEY `surveys_before_survey_id_index` (`before_survey_id`),
  KEY `surveys_organization_id_index` (`organization_id`),
  KEY `surveys_mission_id_index` (`mission_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `surveys` WRITE;
/*!40000 ALTER TABLE `surveys` DISABLE KEYS */;
INSERT INTO `surveys` VALUES (1,'01M9NATGHNDF1E48HKXYXJ6707','Satisfaction patients — avant accompagnement','Enquête anonyme de 2 minutes.',1,'closed','[{\"key\": \"q1\", \"type\": \"rating\", \"label\": \"Comment évaluez-vous l’accueil ?\", \"required\": true}, {\"key\": \"q2\", \"type\": \"rating\", \"label\": \"Comment évaluez-vous le temps d’attente ?\", \"required\": true}, {\"key\": \"q3\", \"type\": \"choice\", \"label\": \"Recommanderiez-vous cette pharmacie ?\", \"options\": [\"Oui\", \"Peut-être\", \"Non\"], \"required\": false}, {\"key\": \"q4\", \"type\": \"text\", \"label\": \"Un commentaire pour nous aider à progresser ?\", \"required\": false}]',NULL,NULL,NULL,'2026-12-12 14:34:29','2026-12-12 14:34:29'),(2,'01M9NATGHX4BFG0TTH85P2V4QS','Satisfaction patients — après accompagnement','Enquête anonyme de 2 minutes.',1,'open','[{\"key\": \"q1\", \"type\": \"rating\", \"label\": \"Comment évaluez-vous l’accueil ?\", \"required\": true}, {\"key\": \"q2\", \"type\": \"rating\", \"label\": \"Comment évaluez-vous le temps d’attente ?\", \"required\": true}, {\"key\": \"q3\", \"type\": \"choice\", \"label\": \"Recommanderiez-vous cette pharmacie ?\", \"options\": [\"Oui\", \"Peut-être\", \"Non\"], \"required\": false}, {\"key\": \"q4\", \"type\": \"text\", \"label\": \"Un commentaire pour nous aider à progresser ?\", \"required\": false}]',1,NULL,NULL,'2026-12-12 14:34:29','2026-12-12 14:34:29');
/*!40000 ALTER TABLE `surveys` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ulid` char(26) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `first_name` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `last_name` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `google_id` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `job_title` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `city` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `country` varchar(2) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'BF',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `locale` varchar(5) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'fr',
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `must_change_password` tinyint(1) NOT NULL DEFAULT '0',
  `two_factor_secret` text COLLATE utf8mb4_unicode_ci,
  `two_factor_recovery_codes` text COLLATE utf8mb4_unicode_ci,
  `two_factor_confirmed_at` timestamp NULL DEFAULT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `last_login_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  UNIQUE KEY `users_ulid_unique` (`ulid`),
  UNIQUE KEY `users_google_id_unique` (`google_id`),
  KEY `users_status_index` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'01M9NAT6MCS00FAGY4DQHYBY2D','Aissata Aisha BELEM',NULL,NULL,'admin@prime.test',NULL,NULL,NULL,NULL,'BF','active','fr','2026-12-12 14:34:19','$2y$12$L7R1AuweHRJvvZ5optdLiuOAmqx754nb4/oBM2jusp929EJS715BK',0,NULL,NULL,NULL,NULL,'2026-12-12 14:34:19','2026-12-15 18:25:51','2026-12-15 17:38:30',NULL),(2,'01M9NAT76WP1YAKJW77V7WTAR2','Aissata Aisha BELEM (formatrice)',NULL,NULL,'formatrice@prime.test',NULL,NULL,NULL,NULL,'BF','active','fr','2026-12-12 14:34:19','$2y$12$7yjHIak2VKZQ1z1mATMgcOBu8OFD6P3kFitPrhly7LxQ.odXfQamy',0,NULL,NULL,NULL,NULL,'2026-12-12 14:34:19','2026-12-15 14:16:42','2026-12-15 14:16:42',NULL),(3,'01M9NAT7W2C09QDA8CBG1HV5RG','Mutuelle Wend-Panga',NULL,NULL,'organisation@prime.test',NULL,NULL,NULL,NULL,'BF','active','fr','2026-12-12 14:34:20','$2y$12$qt7/WgZZ8r/g4Ev7GHbAvOUbN3DDC6Kcm1M6BDdwc5tlK43LVrf2S',0,NULL,NULL,NULL,NULL,'2026-12-12 14:34:20','2026-12-12 14:34:20',NULL,NULL),(4,'01M9NAT8NMX2KGTHP86733PFSP','Awa Ouédraogo',NULL,NULL,'apprenant@prime.test',NULL,NULL,NULL,NULL,'BF','active','fr','2026-12-12 14:34:21','$2y$12$bwcoH8k7bJ6J5zhqbu5.B.8EiggC7TlcpY7X2f63kxzmmgbSt.DVG',0,NULL,NULL,NULL,'eIntmUDTu4niR3WmrC55Ui74VwBFOm3DesYQaviBBCdL657NV9OkMyQZQOg0','2026-12-12 14:34:21','2026-12-15 15:54:38','2026-12-15 15:54:38',NULL),(5,'01M9NATHE4XT6EW6CXR8W5TTDJ','Salimata Ouédraogo',NULL,NULL,'salimata.ouedraogo@wend-panga.test',NULL,'+226 70 00 00 01',NULL,NULL,'BF','active','fr','2026-12-12 14:34:30','$2y$12$qFvoP4wArNyP6qk1R5oaE.1T1KSkhfY1M8YWzc/Asz2bWhD7iRVjK',0,NULL,NULL,NULL,NULL,'2026-12-12 14:34:30','2026-12-12 14:34:30',NULL,NULL),(6,'01M9NATJ71M62K4TFQ7ZDD9FJ2','Boukary Sawadogo',NULL,NULL,'boukary.sawadogo@wend-panga.test',NULL,'+226 70 00 00 02',NULL,NULL,'BF','active','fr','2026-12-12 14:34:31','$2y$12$dlVnt55LnCjguy3nYOXuoOVT7nnSXWnZhd9mlY0.Be0ILVLiaL/Uu',0,NULL,NULL,NULL,NULL,'2026-12-12 14:34:31','2026-12-12 14:34:31',NULL,NULL),(7,'01M9TQ707TS4KF4ERNETZ624E8','hugues mihin','hugues','mihin','huguesaime.mihin@gmail.com',NULL,'+22661771556',NULL,NULL,'BF','active','fr',NULL,'$2y$12$TPuTQD5co.1gS.QBURVWT.SeGTkTCe0q2dcRgbe4ppnTudClDPR82',0,NULL,NULL,NULL,NULL,'2026-12-14 16:47:13','2026-12-14 16:47:13',NULL,NULL);
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` tinyint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `job_batches` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

