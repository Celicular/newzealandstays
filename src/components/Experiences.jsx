import { motion } from "framer-motion";
import { useRef } from "react";
import { useNavigate } from "react-router-dom";

const experiences = [
  {
    id: 1,
    title: "Private Vineyard Dining",
    description: "Curated wine tastings in Marlborough and Hawke's Bay",
    location_name: "Hawke's Bay",
    location_lat: -39.51,
    location_long: 179.74,
    image:
      "https://images.unsplash.com/photo-1681181753416-0cee566156b4?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3w3Nzg4Nzd8MHwxfHNlYXJjaHwxfHxoYXdrZXMlMjBiYXklMjB2aW5leWFyZCUyMG5ldyUyMHplYWxhbmR8ZW58MXx8fHwxNzcwNzM5MTk4fDA&ixlib=rb-4.1.0&q=80&w=1080",
  },
  {
    id: 2,
    title: "Helicopter Alpine Landings",
    description: "Remote glacier experiences with expert guides",
    location_name: "Queenstown & Wanaka",
    location_lat: -44.28,
    location_long: 169.18,
    image:
      "https://images.unsplash.com/photo-1676796105438-1396832ae827?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3w3Nzg4Nzd8MHwxfHNlYXJjaHwxfHxuZXclMjB6ZWFsYW5kJTIwbGFrZSUyMG1vdW50YWluJTIwbGFuZHNjYXBlfGVufDF8fHx8MTc3MDczOTE5Nnww&ixlib=rb-4.1.0&q=80&w=1080",
  },
  {
    id: 3,
    title: "Guided Fiord Cruises",
    description: "Private charters through Milford and Doubtful Sounds",
    location_name: "Fiordland National Park",
    location_lat: -45.29155285,
    location_long: 167.48799310101927,
    image:
      "https://images.unsplash.com/photo-1713860015791-7d8b946fc19c?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3w3Nzg4Nzd8MHwxfHNlYXJjaHwxfHxtaWxmb3JkJTIwc291bmQlMjBmaW9yZGxhbmQlMjBuZXclMjB6ZWFsYW5kfGVufDF8fHx8MTc3MDczOTE5Nnww&ixlib=rb-4.1.0&q=80&w=1080",
  },
  {
    id: 4,
    title: "Wellness Retreats",
    description: "Restorative spa experiences in natural settings",
    location_name: "Canterbury",
    location_lat: -43.53,
    location_long: 172.64,
    image:
      "https://images.unsplash.com/photo-1688660943044-ad12f7265d2d?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3w3Nzg4Nzd8MHwxfHNlYXJjaHwxfHxsYWtlJTIwdGVrYXBvJTIwbmV3JTIwemVhbGFuZHxlbnwxfHx8fDE3NzA3MzkxOTh8MA&ixlib=rb-4.1.0&q=80&w=1080",
  },
  {
    id: 5,
    title: "Cultural Experiences",
    description: "Respectful encounters with Māori heritage",
    location_name: "Northland",
    location_lat: -35.29,
    location_long: 174.10,
    image:
      "https://images.unsplash.com/photo-1593210563043-6bec3f4bebee?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3w3Nzg4Nzd8MHwxfHNlYXJjaHwxfHxub3J0aGxhbmQlMjBiYXklMjBpc2xhbmRzJTIwbmV3JTIwemVhbGFuZHxlbnwxfHx8fDE3NzA3MzkyMDB8MA&ixlib=rb-4.1.0&q=80&w=1080",
  },
];

function ExperienceCard({ experience, onCardClick }) {
  return (
    <motion.div
      initial={{ opacity: 0, x: 30 }}
      whileInView={{ opacity: 1, x: 0 }}
      viewport={{ once: true }}
      transition={{ duration: 0.5, ease: "easeOut" }}
      className="flex-shrink-0 w-[85vw] sm:w-[400px] group cursor-pointer"
      onClick={() => onCardClick(experience)}
    >
      <div className="relative overflow-hidden rounded-[1.75rem] aspect-[4/3] mb-6">
        <img
          src={experience.image}
          alt={experience.title}
          className="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105"
        />
        <div className="absolute inset-0 bg-gradient-to-t from-[var(--deep-forest)] via-transparent to-transparent opacity-60"></div>
        <div className="absolute bottom-4 left-4 bg-white/95 px-3 py-1 rounded-full text-xs font-medium text-[var(--deep-forest)]">
          {experience.location_name}
        </div>
      </div>
      <div className="space-y-2 px-2">
        <h3 className="text-xl" style={{ fontFamily: "var(--font-serif)" }}>
          {experience.title}
        </h3>
        <p className="text-sm opacity-70 leading-relaxed">
          {experience.description}
        </p>
      </div>
    </motion.div>
  );
}

export default function Experiences() {
  const scrollRef = useRef(null);
  const navigate = useNavigate();

  const handleCardClick = (experience) => {
    // Save location to localStorage and navigate
    const selectedLocation = {
      location_name: experience.location_name,
      location_lat: experience.location_lat,
      location_long: experience.location_long,
    };
    localStorage.setItem("selectedLocation", JSON.stringify(selectedLocation));
    navigate("/listings");
  };

  return (
    <section id="experiences" className="py-32 overflow-hidden">
      <div className="max-w-[1400px] mx-auto px-6 lg:px-12">
        <motion.div
          initial={{ opacity: 0, y: 20 }}
          whileInView={{ opacity: 1, y: 0 }}
          viewport={{ once: true }}
          transition={{ duration: 0.6, ease: "easeOut" }}
          className="mb-16"
        >
          <h2
            className="text-4xl md:text-5xl mb-6"
            style={{ fontFamily: "var(--font-serif)" }}
          >
            Curated Experiences
          </h2>
          <p className="text-lg opacity-80 max-w-2xl leading-relaxed">
            Beyond accommodation — immerse yourself in the essence of New
            Zealand.
          </p>
        </motion.div>
      </div>

      <div
        ref={scrollRef}
        className="flex space-x-8 overflow-x-auto scrollbar-hide px-6 lg:px-12 pb-4"
        style={{ scrollbarWidth: "none", msOverflowStyle: "none" }}
      >
        {experiences.map((experience) => (
          <ExperienceCard key={experience.id} experience={experience} onCardClick={handleCardClick} />
        ))}
      </div>
    </section>
  );
}
