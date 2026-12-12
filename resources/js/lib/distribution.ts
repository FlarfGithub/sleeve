export type Distribution = {
  mode: 'simulated';
  status: 'draft' | 'distributed';
  distributed_at: string | null;
  platforms: { platform: string; label: string; status: 'draft' | 'distributed' }[];
};
