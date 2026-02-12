import { motion, AnimatePresence } from "motion/react";
import { X, ChevronLeft, ChevronRight } from "lucide-react";
import { useState, useEffect, useRef } from "react";

export function GalleryModal({
  images,
  isOpen,
  onClose,
  initialIndex = 0,
  title,
}) {
  const [currentIndex, setCurrentIndex] = useState(initialIndex);
  const thumbnailContainerRef = useRef(null);

  const nextImage = () => {
    setCurrentIndex((prev) => (prev + 1) % images.length);
  };

  const prevImage = () => {
    setCurrentIndex((prev) => (prev - 1 + images.length) % images.length);
  };

  const handleKeyDown = (e) => {
    if (e.key === "ArrowRight") nextImage();
    if (e.key === "ArrowLeft") prevImage();
    if (e.key === "Escape") onClose();
  };

  // Auto-scroll thumbnails to keep selected image centered
  useEffect(() => {
    const thumbnails = document.querySelectorAll("[data-thumbnail]");
    thumbnails.forEach((thumb, idx) => {
      if (idx === currentIndex) {
        thumb.scrollIntoView({
          behavior: "smooth",
          block: "nearest",
          inline: "center",
        });
      }
    });
  }, [currentIndex]);

  // Reset thumbnail scroll position when modal opens
  useEffect(() => {
    if (isOpen && thumbnailContainerRef.current) {
      thumbnailContainerRef.current.scrollLeft = 0;
    }
  }, [isOpen]);

  if (!isOpen || !images || images.length === 0) return null;

  return (
    <AnimatePresence>
      {isOpen && (
        <motion.div
          initial={{ opacity: 0 }}
          animate={{ opacity: 1 }}
          exit={{ opacity: 0 }}
          onClick={onClose}
          onKeyDown={handleKeyDown}
          className="fixed inset-0 z-50 bg-black/90 flex items-center justify-center p-4"
        >
          <motion.div
            initial={{ scale: 0.9, opacity: 0 }}
            animate={{ scale: 1, opacity: 1 }}
            exit={{ scale: 0.9, opacity: 0 }}
            onClick={(e) => e.stopPropagation()}
            className="relative w-full max-w-4xl h-[80vh] flex flex-col"
          >
            {/* Close Button */}
            <button
              onClick={onClose}
              className="absolute top-4 right-4 z-10 p-3 bg-background/80 hover:bg-background/90 rounded-full transition-colors cursor-pointer"
            >
              <X className="w-6 h-6 text-foreground" />
            </button>

            {/* Main Image */}
            <motion.div
              key={currentIndex}
              initial={{ opacity: 0 }}
              animate={{ opacity: 1 }}
              className="flex-1 relative overflow-hidden rounded-2xl"
            >
              <img
                src={images[currentIndex]}
                alt={`${title} - Image ${currentIndex + 1}`}
                className="w-full h-full object-contain"
              />
            </motion.div>

            {/* Navigation Buttons */}
            {images.length > 1 && (
              <>
                <button
                  onClick={prevImage}
                  className="absolute left-4 top-1/2 -translate-y-1/2 p-3 bg-background/80 hover:bg-background/90 rounded-full transition-colors cursor-pointer"
                >
                  <ChevronLeft className="w-6 h-6 text-foreground" />
                </button>
                <button
                  onClick={nextImage}
                  className="absolute right-4 top-1/2 -translate-y-1/2 p-3 bg-background/80 hover:bg-background/90 rounded-full transition-colors cursor-pointer"
                >
                  <ChevronRight className="w-6 h-6 text-foreground" />
                </button>
              </>
            )}

            {/* Counter & Thumbnails */}
            <div className="mt-4 space-y-4">
              {/* Counter */}
              <div className="text-center text-background/80">
                <p className="text-sm">
                  {currentIndex + 1} / {images.length}
                </p>
              </div>

              {/* Thumbnails */}
              {images.length > 1 && (
                <div
                  ref={thumbnailContainerRef}
                  className="flex gap-2 overflow-x-auto pb-2"
                >
                  {images.map((img, idx) => (
                    <motion.button
                      key={idx}
                      data-thumbnail
                      whileHover={{ scale: 1.05 }}
                      onClick={() => setCurrentIndex(idx)}
                      className={`flex-shrink-0 w-16 h-16 rounded-lg overflow-hidden border-2 transition-colors ${
                        idx === currentIndex
                          ? "border-accent"
                          : "border-transparent hover:border-border"
                      }`}
                    >
                      <img
                        src={img}
                        alt={`Thumbnail ${idx + 1}`}
                        className="w-full h-full object-cover"
                      />
                    </motion.button>
                  ))}
                </div>
              )}
            </div>
          </motion.div>
        </motion.div>
      )}
    </AnimatePresence>
  );
}
