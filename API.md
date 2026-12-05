# Quince Engine: Admin API

Quince Engine has **no endpoint of its own**: it is the theme engine and the back
office home of the Quince modules, not a data source. It adds one field to the product
through the PrestaShop 9.2 extra properties mechanism, **video links**, which is
therefore read and written through the native Admin API `Product` resource, under
`extraProperties`, with the native product scopes (`product_read`, `product_write`).

For the endpoints of the other Quince modules see their own `API.md` files, and the
overview at <https://quinceproject.github.io/api/>.

---

## 1. Video links: `quince_videos`

| Property | Label in the product form | Scope |
|---|---|---|
| `quince_videos` | Video links | per language (and per shop in a multistore) |

The field stands in the product form right under the images. The value is text:
**YouTube or Vimeo addresses separated by commas**, at most 1000 characters. The theme
shows the films in the product gallery, next to the photos, in the order they are
written. Accepted forms: `youtube.com/watch?v=…`, `youtu.be/…`, `youtube.com/shorts/…`,
`youtube.com/embed/…` and `vimeo.com/…`. An address the engine does not recognise is
ignored.

```
https://www.youtube.com/watch?v=aaaaaaaaaaa,https://vimeo.com/000000000
```

Because the field is per language, a product can have a different film for each
language of the shop, for example a voice-over in the customer's language.

---

## 2. Reading and writing

```http
GET /admin-api/products/{productId}?shopId=1
```

```json
{
  "productId": 21,
  "extraProperties": {
    "quince_engine": {
      "quince_videos": {
        "pl-PL": "https://www.youtube.com/watch?v=aaaaaaaaaaa",
        "en-US": ""
      }
    }
  }
}
```

Writing goes through the native `PATCH /admin-api/products/{productId}` with the same
`extraProperties` structure and the `product_write` scope. See the PrestaShop Admin API
documentation for authentication and the rest of the product resource.
