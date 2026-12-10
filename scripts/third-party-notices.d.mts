export interface NoticeOptions {
  records?: string;
  overrides?: string;
  bundles?: string[];
}
export function notices(options?: NoticeOptions): string;
export function run(
  options?: NoticeOptions & { check?: boolean; output?: string; log?: (m: string) => void; error?: (m: string) => void },
): number;
