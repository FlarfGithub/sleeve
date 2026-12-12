export async function request<T = Record<string, unknown>>(path: string, method = "GET", data?: object): Promise<T> {
  const token = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content;
  const headers: Record<string, string> = { Accept: "application/json" };
  if (method !== "GET") {
    if (!token) throw new Error("Session unavailable. Reload the page.");
    headers["X-CSRF-TOKEN"] = token;
  }
  if (data && !(data instanceof FormData)) headers["Content-Type"] = "application/json";
  const response = await fetch(path, { method, headers, credentials: "same-origin", redirect: "error", body: data instanceof FormData ? data : data ? JSON.stringify(data) : undefined });
  const result = await response.json().catch(() => ({}));
  if (!response.ok) {
    const errors = Object.values(result.errors ?? {}).flat().filter((x): x is string => typeof x === "string");
    throw new Error(errors.join(" ") || (response.status === 419 ? "Session expired. Reload the page." : response.status === 401 ? "Sign in again." : response.status === 429 ? "Too many requests. Try again later." : response.status >= 500 ? "Service temporarily unavailable." : result.message || "Request failed."));
  }
  return result as T;
}
export function navigate(path: string) {
  if (["/", "/workspace", "/verify-email", "/two-factor", "/login", "/account"].includes(path) || /^\/events\/[A-Za-z0-9]{32}$/.test(path)) location.assign(path);
}
