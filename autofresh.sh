#!/bin/bash
PERSEN_UNTUNG=5


getProducts() {
    local service_id="${1}"
    local game_name="${2}"

    echo "SERVICE ID : $service_id | GAME : $game_name " 
    #response=$(curl -s "?filter_type=game&filter_value=Free%20Fire&service_id=3&percent=1")
    response=$(curl -s --get \
    --data-urlencode "filter_type=game" \
    --data-urlencode "filter_value=$game_name" \
    --data-urlencode "service_id=$service_id" \
    --data-urlencode "percent=$PERSEN_UNTUNG" \
    https://beliitem.com/api/services/refresh-game)
    echo $response >> response.json
    echo $response
}
#############################################
# SERVICE ID LIST
#############################################
# 14 = Valorant 
# 16 = PUBG MOBILE
# 17 = GENSHIN IMPACT
# 19  = MOBILE LEGENDS
# 20 = TOWER OF FANTASY
# 21 = FREE FIRE
#############################################
# SERVICE ID BERUBAH KETIKA LU HAPUS SERVICES DI WEB.
#############################################


# FETCH MOBILE LEGENDS
getProducts 19 "Mobile Legends A"
getProducts 19 "Mobile Legends B"

# FETCH VALORANT
getProducts 14 "Valorant"

# FETCH PUBG
getProducts 16 "PUBGM GLOBAL"
getProducts 16 "PUBGM INDO A"

# FETCH GENSHIN IMPACT
getProducts 17 "Genshin Impact"

# FETCH TOWER OF FANTASY
getProducts 20 "Tower of Fantasy"

# FETCH FREE FIRE
getProducts 21 "Free Fire"