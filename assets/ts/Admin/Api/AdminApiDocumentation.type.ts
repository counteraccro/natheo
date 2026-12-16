/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressource de la documentation complète de l'API v2
 */

/** Spécification OpenAPI, lue en partie par l'écran et rendue en entier par Swagger UI */
export interface OpenApiSpec {
  openapi: string;
  info: { title: string; version: string };
  paths: Record<string, unknown>;
  [key: string]: unknown;
}

/** GET /admin/api_documentation */
export interface AdminApiDocumentation {
  spec: OpenApiSpec;
}
