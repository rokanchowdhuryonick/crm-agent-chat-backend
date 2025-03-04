#!/usr/bin/env bash
# Use: ./wait-for-it.sh host:port [-t timeout] [-- command args]

cmdname=$(basename $0)
timeout=15
quiet=0
host=""
port=""

usage() {
  echo "Usage: $cmdname host:port [-t timeout] [-- command args]"
  exit 1
}

if [ $# -eq 0 ]; then usage; fi

while [[ $# -gt 0 ]]
do
  case "$1" in
    *:* )
    hostport=(${1//:/ })
    host=${hostport[0]}
    port=${hostport[1]}
    shift 1
    ;;
    -t)
    timeout="$2"
    if [[ $timeout == "" ]]; then break; fi
    shift 2
    ;;
    --)
    shift
    break
    ;;
    --help)
    usage
    ;;
    *)
    echo "Unknown argument: $1"
    usage
    ;;
  esac
done

wait_for() {
  for i in `seq $timeout` ; do
    nc -z "$host" "$port" > /dev/null 2>&1
    
    result=$?
    if [ $result -eq 0 ] ; then
      return 0
    fi
    sleep 1
  done
  return 1
}

wait_for
result=$?
if [ $result -ne 0 ] ; then
  echo "Operation timed out" >&2
  exit 1
fi

exit 0