# Catalog API for the online shop

Give this file to the person who runs PHP Point of Sale at `http://192.168.2.100/RETAIL`.

The online shop needs one JSON list of what the till is selling. Today that list is built by exporting Excel and reading it on the shop PC. This API replaces that export. The shop system, on the shop network or online, reads this API and updates the website from it. No spreadsheet.

The website keeps its own photos, descriptions, and any item an admin hid by hand. Do not send those.

## Price and quantity

These two follow the till. When a price or a stock count changes on the local system, the next response of this API must already show the new numbers. The shop reads this list about every 2 minutes and writes the change onto the website.

### Price

Each row has its own price. The website shows that row's `selling_price`.

- Parent `selling_price` and `cost_price` are the price and cost of **one piece**.
- Pack `selling_price` and `cost_price` are the price and cost of **one carton or roll**.

Honeywell's carton moves from 12700 to 13000. The pack row `20140@1902` sends `"selling_price": 13000`. The website updates that carton price. It does not divide 13000 by 20 to invent a piece price. If the piece price moves from 700 to 750, the parent row `20140` sends `"selling_price": 750`.

A normal item is the same. Ikees Ginger `10001` at 2200 becomes 2500 by sending `"selling_price": 2500` on that one row.

### Quantity

The parent row carries **pieces** now in the till. The website turns that into cartons:

```
cartons on the shelf = floor(parent quantity / pack unit_quantity)
```

Honeywell sells one carton. Pieces go from 1506 to 1486. The parent sends `"quantity": 1486`. The pack keeps `"unit_quantity": 20`. The website shows `floor(1486 / 20) = 74` cartons.

Send 1486, not 74. A parent quantity of 74 would show `floor(74 / 20) = 3` cartons.

Ikees Ginger has no pack. Its own `quantity` is the stock. Selling the last one means that row sends `"quantity": 0`, and the website marks it out of stock.

## The request

```
GET http://192.168.2.100/RETAIL/index.php/api/v1/items/data
```

Return the **whole live catalog** in that response. The same address today returns only the last item that was edited. A sync cannot use a one-item list.

`?all=1` may keep returning the full list as well. The address with no query must return the full list too.

One JSON array. No paging. About 15,000 live rows, plus one row for every pack.

Leave out deleted items. An item that is inactive but still in the till stays in the list, with `inactive` set.

## Two rows when an item has a pack

The till stocks **pieces** on the parent item. A carton or roll is a second row whose id is `parentId@variationId`.

The online shop does this itself:

```
cartons available = floor(parent quantity / pack unit_quantity)
```

Honeywell Spaghetti, parent id `20140`, pack id `20140@1902`:

- Parent quantity in the till: **1506** pieces
- Pack size: **20**
- Cartons the website shows: `floor(1506 / 20) = 75`

Send **1506** on the parent. Send **20** as `unit_quantity` on the pack. Do not send only the pack, and do not send 75 as the parent's quantity. `floor(75 / 20)` is 3, which is the wrong stock.

The 75 on the current pack row is the carton count. The API this shop needs is the piece count on the parent. The remainder matters: 1500 and 1506 both show 75 cartons, but the next piece sold has to come off 1506, not off a guessed 1500.

Milo sachets are the same parent pieces seen through two pack sizes. Parent `10042`:

| Row | Id | unit_quantity | What the website shows from 9640 pieces |
| --- | --- | --- | --- |
| Parent | `10042` | 1 | 9640 pieces in stock |
| Roll | `10042@4661` | 10 | floor(9640 / 10) = 964 rolls |
| Carton | `10042@4662` | 200 | floor(9640 / 200) = 48 cartons |

Use `@` between the parent id and the variation id. Do not use `#`.

## Fields on every row

Numbers are plain numbers: `13000`, not `"13,000"`.

| Field | Required | Meaning |
| --- | --- | --- |
| `pos_item_id` | yes | Till item id. Parent is `20140`. Pack is `20140@1902`. |
| `name` | yes | Till item name. |
| `category` | yes | Category name, such as `SPAGHETTI & MACARONI`. Same name on the parent and its packs. |
| `selling_price` | yes | Price for this row. The parent price is the piece price. The pack price is the carton or roll price. |
| `cost_price` | yes | Cost for this row, same split as the selling price. |
| `quantity` | yes on the parent | Pieces in stock on the parent (`1506`). On a pack, send the same parent piece count or omit `quantity`. The website does not use a pack's quantity as the carton count. |
| `unit_quantity` | yes | Pieces in one selling unit. `1` on a normal item and on the parent. `20` on the Honeywell carton. `10` on the Milo roll, `200` on the Milo carton. This is the till column Quantity Unit Quantity. It is not the stock count. |
| `inactive` | yes | `false` means still for sale. `true` means still in the till but hidden online. Send inactive rows. Do not delete them from the list. |
| `barcodes` | yes | Array of every barcode on that row. `[]` when there is none. More than one barcode stays in the array. Example: `["6988966980854", "6927172726351"]`. |
| `promo_price` | when a promo is on | Promo selling price. `null` when there is no promo. |
| `promo_start_at` | when a promo is on | `2026-12-01 00:00:00` or null. |
| `promo_end_at` | when a promo is on | `2026-12-31 23:59:59` or null. |
| `last_modified` | yes | Last time the till changed the row. `2026-12-14 09:12:04`. An older time must not overwrite a newer one. |

`inactive` is the only on/off flag. Do not also send a separate `active` field.

## Example

```json
[
  {
    "pos_item_id": "20140",
    "name": "Honeywell Spaghetti 500g*20",
    "category": "SPAGHETTI & MACARONI",
    "selling_price": 700,
    "cost_price": 627.5,
    "quantity": 1506,
    "unit_quantity": 1,
    "inactive": false,
    "barcodes": [],
    "promo_price": null,
    "promo_start_at": null,
    "promo_end_at": null,
    "last_modified": "2026-12-14 09:12:04"
  },
  {
    "pos_item_id": "20140@1902",
    "name": "Honeywell Spaghetti 500g*20 (carton)",
    "category": "SPAGHETTI & MACARONI",
    "selling_price": 13000,
    "cost_price": 12450,
    "quantity": 1506,
    "unit_quantity": 20,
    "inactive": false,
    "barcodes": [],
    "promo_price": null,
    "promo_start_at": null,
    "promo_end_at": null,
    "last_modified": "2026-12-14 09:12:04"
  },
  {
    "pos_item_id": "10001",
    "name": "Ikees Ginger Powder Big",
    "category": "SPICES",
    "selling_price": 2200,
    "cost_price": 2100,
    "quantity": 1,
    "unit_quantity": 1,
    "inactive": false,
    "barcodes": [],
    "promo_price": null,
    "promo_start_at": null,
    "promo_end_at": null,
    "last_modified": "2026-12-11 10:09:40"
  }
]
```

A normal item with no pack is one row. `unit_quantity` is 1. `quantity` is the pieces on hand.

## Rows to leave out

- Deleted till items. Omit the row. Do not send `deleted: 1`.
- Photos and `image_url`.
- Descriptions.
- Anything the website typed by hand.

## What is wrong with the JSON that is live today

`GET /items/data?all=1` is a full list, but it is not this contract yet:

- The parent row is missing. Honeywell arrives only as `20140@1902`.
- That pack's `quantity` is already 75, the carton count, not 1506 pieces.
- About 20,000 deleted rows are included (`deleted: 1`). Leave them out.
- Prices are strings with commas (`"13,000"`).
- Extra barcodes sit in `other_barcodes` instead of one `barcodes` array.
- Some pack ids use `#` (`449@6823` is fine; `12297#4859` is not). Use `@`.
- `promo_price` is missing.
- The address without `?all=1` returns one row, the last edit.

After the list above matches, the shop can read this API and stop the Excel export.
