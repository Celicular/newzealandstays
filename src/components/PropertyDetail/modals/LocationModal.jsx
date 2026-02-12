import { motion, AnimatePresence } from "motion/react";
import { X } from "lucide-react";

export function LocationModal({ isOpen, onClose, description, location }) {
  return (
    <AnimatePresence>
      {isOpen && (
        <motion.div
          initial={{ opacity: 0 }}
          animate={{ opacity: 1 }}
          exit={{ opacity: 0 }}
          onClick={onClose}
          className="fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4"
        >
          <motion.div
            initial={{ scale: 0.95, opacity: 0 }}
            animate={{ scale: 1, opacity: 1 }}
            exit={{ scale: 0.95, opacity: 0 }}
            onClick={(e) => e.stopPropagation()}
            className="bg-background rounded-3xl w-full max-w-2xl max-h-[85vh] overflow-y-auto shadow-2xl border border-border"
          >
            {/* Header */}
            <div className="sticky top-0 bg-background border-b border-border p-6 flex justify-between items-center z-10">
              <h2 className="text-2xl font-serif text-foreground">
                About This Location
              </h2>
              <button
                onClick={onClose}
                className="p-2 hover:bg-secondary rounded-lg transition-colors cursor-pointer"
              >
                <X className="w-6 h-6 text-foreground" />
              </button>
            </div>

            {/* Content */}
            <div className="p-6 md:p-8">
              <h3 className="text-lg font-serif text-foreground mb-4">
                {location}
              </h3>
              <p className="text-foreground/90 leading-relaxed whitespace-pre-wrap text-base">
                {description}
              </p>
            </div>

            {/* Footer */}
            <div className="sticky bottom-0 bg-background/95 border-t border-border px-6 md:px-8 py-4 flex justify-end">
              <button
                onClick={onClose}
                className="px-6 py-2 bg-accent text-accent-foreground rounded-lg hover:opacity-90 transition-opacity font-medium"
              >
                Close
              </button>
            </div>
          </motion.div>
        </motion.div>
      )}
    </AnimatePresence>
  );
}
