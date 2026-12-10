import type { Plugin } from 'vite';

export const LICENSE_FILE: RegExp;
export function packageDir(id: string): string | null;
export function licenseDir(id: string): string | null;
export function collect(bundle: Record<string, unknown>, root: string): string[];
export function thirdParty(name: string, target?: string): Plugin;
