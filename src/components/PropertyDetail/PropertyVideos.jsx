import { motion } from "motion/react";
import { Play } from "lucide-react";

export function PropertyVideos({ video1, video2, onVideoClick }) {
  const videos = [video1, video2].filter(Boolean);

  if (!videos || videos.length === 0) return null;

  const getYoutubeEmbedUrl = (url) => {
    if (!url) return null;
    if (url.includes("youtube.com/watch?v=")) {
      const videoId = url.split("v=")[1]?.split("&")[0];
      return `https://www.youtube.com/embed/${videoId}`;
    }
    if (url.includes("youtu.be/")) {
      const videoId = url.split("youtu.be/")[1]?.split("?")[0];
      return `https://www.youtube.com/embed/${videoId}`;
    }
    return url;
  };

  return (
    <motion.section
      initial={{ opacity: 0, y: 20 }}
      whileInView={{ opacity: 1, y: 0 }}
      viewport={{ once: true }}
      className="py-8 md:py-12 border-t border-border"
    >
      <h2 className="text-3xl md:text-4xl font-serif text-foreground mb-8">
        Property Videos
      </h2>

      <div
        className={`grid grid-cols-1 ${videos.length > 1 ? "md:grid-cols-2" : ""} gap-6`}
      >
        {videos.map((video, idx) => {
          const embedUrl = getYoutubeEmbedUrl(video);
          return (
            <motion.div
              key={idx}
              initial={{ opacity: 0, scale: 0.95 }}
              whileInView={{ opacity: 1, scale: 1 }}
              viewport={{ once: true }}
              transition={{ delay: idx * 0.1 }}
              className="relative rounded-2xl overflow-hidden bg-secondary h-96 group cursor-pointer"
              onClick={() =>
                onVideoClick && onVideoClick(video, `Property video ${idx + 1}`)
              }
            >
              {embedUrl ? (
                <>
                  <iframe
                    src={embedUrl}
                    title={`Property video ${idx + 1}`}
                    className="w-full h-full pointer-events-none"
                    frameBorder="0"
                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                    allowFullScreen
                  />
                  <div className="absolute inset-0 bg-black/0 group-hover:bg-black/30 transition-colors flex items-center justify-center">
                    <Play className="w-16 h-16 text-white opacity-0 group-hover:opacity-100 transition-opacity" />
                  </div>
                </>
              ) : (
                <div className="flex items-center justify-center h-full">
                  <div className="text-center">
                    <Play className="w-16 h-16 text-accent mx-auto mb-3 opacity-50" />
                    <p className="text-muted-foreground">Video unavailable</p>
                  </div>
                </div>
              )}
            </motion.div>
          );
        })}
      </div>
    </motion.section>
  );
}
