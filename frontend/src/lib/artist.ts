export interface ArtistSite {
  profile: { name: string; bio: string | null };
  releases: { title: string; type: string; url: string }[];
  events: { title: string; date: string; city: string; venue: string; url: string }[];
}