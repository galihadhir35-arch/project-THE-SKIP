-- Ganti password demo di database yang sudah berjalan.
-- buyer@merchverse.com -> Buyer#MerchVerse26
-- admin@merchverse.com -> Admin#MerchVerse26
USE `merchverse`;
UPDATE users SET password_hash = '$2y$10$Vz8VwggBj9jub33hJA.kAuCG7wktsMLIkzQPCurKxS5izoSDf9Dau' WHERE email = 'buyer@merchverse.com';
UPDATE users SET password_hash = '$2y$10$Tccq3LgxbdCIsfb0RhUTR.a1RQsaQXA2FEBWVSrlKHN.lnT2RZaXG' WHERE email = 'admin@merchverse.com';
