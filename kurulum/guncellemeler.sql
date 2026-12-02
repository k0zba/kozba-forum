-- Var olan kurulumlar için şema değişiklikleri: `php kurulum/arac.php guncelle` sırayla çalıştırır.
-- Her ifade tekrar çalıştırılabilir olmalı (MODIFY / IF NOT EXISTS); yeni kurulumda sema.sql zaten güncel hâli içerir.

-- 2026-12: işlem kaydına kategori hedefi
ALTER TABLE yonetim_kayitlari MODIFY hedef_tur ENUM('kullanici','gonderi','yanit','kategori','rol','sistem') NOT NULL;

-- 2026-12: düzenlenebilir roller (roller tablosu); üye rolü artık serbest anahtar
ALTER TABLE kullanicilar MODIFY rol VARCHAR(30) NOT NULL DEFAULT 'uye';
